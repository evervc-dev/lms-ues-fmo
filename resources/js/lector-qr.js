/**
 * Lector de QR con la cámara (RF20, ADR-046). Usa el BarcodeDetector nativo cuando el navegador lo trae y
 * lee códigos QR; si no (iOS Safari, Firefox), el de `barcode-detector`, que corre ZXing en WebAssembly.
 * El .wasm se sirve desde la propia app, no desde un CDN.
 */
import { BarcodeDetector as BarcodeDetectorPonyfill, prepareZXingModule } from 'barcode-detector/ponyfill';
import wasmUrl from 'zxing-wasm/reader/zxing_reader.wasm?url';

prepareZXingModule({
    overrides: {
        locateFile: (ruta, prefijo) => (ruta.endsWith('.wasm') ? wasmUrl : prefijo + ruta),
    },
});

async function crearDetector() {
    if ('BarcodeDetector' in window) {
        try {
            if ((await window.BarcodeDetector.getSupportedFormats()).includes('qr_code')) {
                return new window.BarcodeDetector({ formats: ['qr_code'] });
            }
        } catch {
            // Sigue con el ponyfill.
        }
    }

    return new BarcodeDetectorPonyfill({ formats: ['qr_code'] });
}

/**
 * Reproduce la cámara en `video`. Si el navegador bloquea la reproducción automática (pasa cuando ya no hay un
 * toque reciente del usuario, p. ej. tras esperar el GPS), avisa con `alPedirToque` y espera a que toquen el video.
 */
async function reproducir(video, alPedirToque) {
    try {
        await video.play();
    } catch (error) {
        if (error?.name !== 'NotAllowedError') {
            throw error;
        }
        alPedirToque?.();
        await new Promise((resolver, rechazar) => {
            video.addEventListener('click', () => video.play().then(resolver, rechazar), { once: true });
        });
    }
}

/**
 * Abre la cámara trasera en `video` y llama a `alLeer(texto)` con el primer QR que encuentre.
 * Devuelve una función que apaga la cámara. Si algo falla después de abrirla, la apaga antes de lanzar el error.
 */
export async function leerQr(video, alLeer, alPedirToque) {
    const detector = await crearDetector();
    const flujo = await navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' } }, audio: false });
    let activo = true;

    const detener = () => {
        activo = false;
        flujo.getTracks().forEach((pista) => pista.stop());
        video.srcObject = null;
    };

    try {
        // Como propiedades, no solo atributos: sin `muted` el navegador no reproduce sin un toque del usuario.
        video.muted = true;
        video.playsInline = true;
        video.setAttribute('playsinline', '');
        video.srcObject = flujo;
        await reproducir(video, alPedirToque);
    } catch (error) {
        detener();
        throw error;
    }

    const buscar = async () => {
        if (!activo) {
            return;
        }
        try {
            const [codigo] = await detector.detect(video);
            if (codigo?.rawValue) {
                detener();
                alLeer(codigo.rawValue);

                return;
            }
        } catch {
            // Un fotograma que no se pudo leer: se intenta con el siguiente.
        }
        setTimeout(buscar, 250);
    };
    buscar();

    return detener;
}
