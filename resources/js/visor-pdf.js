/**
 * Visor de PDF (RF11, RF38, ADR-091). Dibuja cada página con PDF.js dentro de un contenedor con scroll. En una lección
 * avisa una sola vez, con `alFinal()`, cuando la última página entra en pantalla.
 *
 * Se usa en todos los PDF en modo visor, no solo en la lección: el iframe con el visor del navegador no muestra el PDF
 * en Chrome para Android (QA 01/12: solo abría en iPhone). Se carga el build `legacy` de PDF.js para que funcione
 * también en navegadores móviles algo antiguos, y la densidad se limita a 2 para no agotar la memoria del teléfono.
 *
 * PDF.js se carga solo al abrir un PDF: no engorda el resto de la aplicación.
 */
export default (url, alFinal = null) => ({
    paginas: 0,
    cargando: true,
    error: false,
    avisado: false,
    observador: null,

    async init() {
        try {
            const pdfjs = await import('pdfjs-dist/legacy/build/pdf.mjs');
            pdfjs.GlobalWorkerOptions.workerSrc = (await import('pdfjs-dist/legacy/build/pdf.worker.min.mjs?url')).default;
            const documento = await pdfjs.getDocument({ url, withCredentials: true }).promise;
            this.paginas = documento.numPages;
            const ancho = this.$refs.paginas.clientWidth || 800;

            for (let numero = 1; numero <= documento.numPages; numero++) {
                const pagina = await documento.getPage(numero);
                const escala = ancho / pagina.getViewport({ scale: 1 }).width;
                const vista = pagina.getViewport({ scale: escala * Math.min(window.devicePixelRatio || 1, 2) });
                const lienzo = document.createElement('canvas');
                lienzo.width = vista.width;
                lienzo.height = vista.height;
                lienzo.style.width = '100%';
                lienzo.className = 'mb-3 rounded bg-white shadow-sm';
                lienzo.setAttribute('aria-label', `Página ${numero} de ${documento.numPages}`);
                this.$refs.paginas.appendChild(lienzo);
                await pagina.render({ canvasContext: lienzo.getContext('2d'), viewport: vista }).promise;
            }
            this.cargando = false;
            if (alFinal) {
                this.observarUltima();
            }
        } catch (e) {
            this.cargando = false;
            this.error = true;
        }
    },

    observarUltima() {
        const ultima = this.$refs.paginas.lastElementChild;
        if (!ultima) {
            return;
        }
        this.observador = new IntersectionObserver((entradas) => {
            if (!this.avisado && entradas.some((e) => e.isIntersecting)) {
                this.avisado = true;
                this.observador.disconnect();
                alFinal();
            }
        }, { root: this.$refs.paginas, threshold: 0.6 });
        this.observador.observe(ultima);
    },

    destroy() {
        this.observador?.disconnect();
    },
});
