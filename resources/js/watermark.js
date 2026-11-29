function gpsText() {
    return new Promise((resolve) => {
        if (!navigator.geolocation) {
            resolve({ text: 'GPS: tidak tersedia', coords: null });
            return;
        }

        let settled = false;
        const timer = setTimeout(() => {
            if (!settled) {
                settled = true;
                resolve({ text: 'GPS: tidak tersedia', coords: null });
            }
        }, 8000);

        navigator.geolocation.getCurrentPosition(
            (pos) => {
                if (settled) {
                    return;
                }
                settled = true;
                clearTimeout(timer);
                const lat = pos.coords.latitude.toFixed(6);
                const lng = pos.coords.longitude.toFixed(6);
                const acc = Math.round(pos.coords.accuracy);
                resolve({ text: `GPS: ${lat}, ${lng} (+-${acc}m)`, coords: `${lat},${lng}` });
            },
            () => {
                if (settled) {
                    return;
                }
                settled = true;
                clearTimeout(timer);
                resolve({ text: 'GPS: tidak tersedia', coords: null });
            },
            { enableHighAccuracy: true, timeout: 7000, maximumAge: 60000 },
        );
    });
}

function stamp() {
    const now = new Date();
    const pad = (n) => String(n).padStart(2, '0');
    return `${pad(now.getDate())}/${pad(now.getMonth() + 1)}/${now.getFullYear()} ${pad(now.getHours())}:${pad(now.getMinutes())}:${pad(now.getSeconds())}`;
}

function wrapText(ctx, text, maxWidth) {
    const words = text.split(' ');
    const lines = [];
    let line = '';

    words.forEach((word) => {
        const candidate = line ? `${line} ${word}` : word;
        if (ctx.measureText(candidate).width > maxWidth && line) {
            lines.push(line);
            line = word;
        } else {
            line = candidate;
        }
    });

    if (line) {
        lines.push(line);
    }

    return lines;
}

async function drawWatermark(file, meta) {
    const bitmap = await createImageBitmap(file);
    const maxEdge = 1600;
    const scale = Math.min(1, maxEdge / Math.max(bitmap.width, bitmap.height));
    const width = Math.round(bitmap.width * scale);
    const height = Math.round(bitmap.height * scale);

    const canvas = document.createElement('canvas');
    canvas.width = width;
    canvas.height = height;
    const ctx = canvas.getContext('2d');
    ctx.drawImage(bitmap, 0, 0, width, height);

    const gps = await gpsText();

    const lines = [
        `Waktu: ${meta.timestamp || stamp()}`,
        `Petugas: ${meta.nipp || '-'} / ${meta.nama || '-'}`,
        `Aset: ${meta.kode_sarpras || '-'}`,
        gps.text,
    ];

    const pad = Math.round(width * 0.018);
    const fontSize = Math.max(12, Math.round(width * 0.026));
    const lineHeight = Math.round(fontSize * 1.35);
    const blockHeight = pad * 2 + lines.length * lineHeight;

    ctx.fillStyle = 'rgba(0, 0, 0, 0.62)';
    ctx.fillRect(0, height - blockHeight, width, blockHeight);

    ctx.font = `${fontSize}px "Segoe UI", Arial, sans-serif`;
    ctx.fillStyle = '#ffffff';
    ctx.textBaseline = 'top';

    lines.forEach((line, index) => {
        const wrapped = wrapText(ctx, line, width - pad * 2);
        wrapped.forEach((part, partIndex) => {
            ctx.fillText(part, pad, height - blockHeight + pad + (index * lineHeight) + (partIndex * fontSize * 0.15));
        });
    });

    const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.88));

    if (!blob) {
        return file;
    }

    const name = file.name.replace(/\.\w+$/, '') + '-wm.jpg';

    return new File([blob], name, { type: 'image/jpeg', lastModified: Date.now() });
}

export async function watermarkFiles(input, meta) {
    if (!input || !input.files || !input.files.length) {
        return { files: [], dataTransfer: null };
    }

    const stamped = [];

    for (const file of Array.from(input.files)) {
        if (!file.type.startsWith('image/')) {
            stamped.push(file);
            continue;
        }

        try {
            stamped.push(await drawWatermark(file, { ...meta, timestamp: meta.timestamp || stamp() }));
        } catch (e) {
            stamped.push(file);
        }
    }

    const dataTransfer = new DataTransfer();
    stamped.forEach((file) => dataTransfer.items.add(file));
    input.files = dataTransfer.files;

    return { files: stamped, dataTransfer };
}
