import { Html5Qrcode, Html5QrcodeSupportedFormats } from 'html5-qrcode';

export function initScanner(elementId, { onDecode, onError } = {}) {
    const scanner = new Html5Qrcode(elementId, {
        formatsToSupport: [
            Html5QrcodeSupportedFormats.QR_CODE,
            Html5QrcodeSupportedFormats.CODE_128,
        ],
        verbose: false,
    });

    let running = false;

    async function start() {
        if (running) {
            return;
        }

        await scanner.start(
            { facingMode: 'environment' },
            { fps: 10, qrbox: { width: 240, height: 240 } },
            (decoded) => {
                running = false;
                scanner.stop().catch(() => {}).finally(() => onDecode?.(decoded));
            },
            (error) => onError?.(error),
        );

        running = true;
    }

    async function stop() {
        if (!running) {
            return;
        }

        running = false;

        try {
            await scanner.stop();
        } catch (e) {
            // ignore
        }
    }

    return { start, stop };
}

export function extractAsetKey(decoded) {
    const raw = String(decoded || '').trim();

    try {
        const url = new URL(raw);
        const segments = url.pathname.split('/').filter(Boolean);
        const last = segments[segments.length - 1];

        if (last) {
            return decodeURIComponent(last);
        }
    } catch (e) {
        // not a URL, use raw text
    }

    return raw;
}
