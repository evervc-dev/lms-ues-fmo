/**
 * Componente Alpine de «Marcar asistencia» (RF20, ADR-045, ADR-046). Primero pide la ubicación, después abre la
 * cámara y envía al servidor el QR, la ubicación y la copia del token de dispositivo de localStorage; la cookie
 * la lee el servidor. Sin ubicación también envía el QR: el servidor registra el intento como «sin ubicación».
 *
 * <div x-data="lectorAsistencia(qrDeLaUrl, textos)">…</div>
 */
function ubicacion() {
    return new Promise((resolver) => {
        if (!('geolocation' in navigator)) {
            resolver(null);

            return;
        }
        navigator.geolocation.getCurrentPosition(
            (p) => resolver({ lat: p.coords.latitude, lng: p.coords.longitude, precision: p.coords.accuracy }),
            () => resolver(null),
            { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 },
        );
    });
}

function tokenLocal() {
    try {
        return localStorage.getItem('device_token');
    } catch {
        return null;
    }
}

export default (qrInicial, textos) => ({
    estado: 'inicio',
    error: null,
    tocar: false,
    ubicacion: null,
    detener: null,

    async empezar() {
        this.error = null;
        this.tocar = false;
        this.estado = 'ubicando';
        this.ubicacion = await ubicacion();

        if (qrInicial) {
            const qr = qrInicial;
            qrInicial = null;

            return this.enviar(qr);
        }

        this.estado = 'leyendo';
        try {
            const { leerQr } = await import('./lector-qr');
            // Por id y no solo por $refs: en el teléfono $refs.video llegó undefined («Cannot set properties of undefined»).
            const video = this.$refs.video ?? document.getElementById('lector-qr-video');
            if (!video) {
                throw new Error('No se encontró el visor de la cámara.');
            }
            const detener = await leerQr(video, (texto) => this.enviar(texto), () => (this.tocar = true));
            this.tocar = false;
            // Si canceló mientras la cámara arrancaba, se apaga ahora.
            this.estado === 'leyendo' ? (this.detener = detener) : detener();
        } catch (error) {
            this.estado = 'inicio';
            this.tocar = false;
            // El nombre técnico (NotAllowedError, NotReadableError…) ayuda a Soporte a saber qué pasó.
            this.error = `${textos.camara} (${error?.name ?? 'Error'}${error?.message ? `: ${error.message}` : ''})`;
        }
    },

    async enviar(qr) {
        this.detener = null;
        this.estado = 'enviando';
        const u = this.ubicacion;
        await this.$wire.marcar(qr, u?.lat ?? null, u?.lng ?? null, u?.precision ?? null, tokenLocal());
        this.estado = 'inicio';
    },

    cancelar() {
        this.detener?.();
        this.detener = null;
        this.tocar = false;
        this.estado = 'inicio';
    },

    destroy() {
        this.detener?.();
    },
});
