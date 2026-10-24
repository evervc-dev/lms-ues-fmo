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
 * Abre la cámara trasera en `video` y llama a `alLeer(texto)` con el primer QR que encuentre.
 * Devuelve una función que apaga la cámara.
 */
export async function leerQr(video, alLeer) {
    const detector = await crearDetector();
    const flujo = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' }, audio: false });
    let activo = true;

    video.srcObject = flujo;
    video.setAttribute('playsinline', '');
    await video.play();

    const detener = () => {
        activo = false;
        flujo.getTracks().forEach((pista) => pista.stop());
        video.srcObject = null;
    };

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
