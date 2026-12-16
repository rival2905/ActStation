// Decode and resize local photos before passing them to the Studio renderer.
(() => {
    'use strict';
    const context = canvas => canvas.getContext('2d');
    // Read dimensions before decoder allocation; compressed files can hide huge images.
    function imageSize(buffer, mime) {
        const data = new DataView(buffer);
        const length = data.byteLength;
        const ascii = (offset, count) => {
            if (offset + count > length) return '';
            return String.fromCharCode(...new Uint8Array(buffer, offset, count));
        };
        if (mime === 'image/png' && length >= 33 && data.getUint32(0) === 0x89504e47 && data.getUint32(4) === 0x0d0a1a0a && data.getUint32(8) === 13 && ascii(12, 4) === 'IHDR') {
            return [data.getUint32(16), data.getUint32(20)];
        }
        if (mime === 'image/jpeg' && length >= 4 && data.getUint16(0) === 0xffd8) {
            let pos = 2;
            while (pos + 3 < length) {
                if (data.getUint8(pos++) !== 0xff) break;
                while (pos < length && data.getUint8(pos) === 0xff) pos++;
                if (pos >= length) break;
                const marker = data.getUint8(pos++);
                if (marker === 0xda || marker === 0xd9) break;
                if (marker === 0x01 || (marker >= 0xd0 && marker <= 0xd7)) continue;
                if (pos + 2 > length) break;
                const size = data.getUint16(pos);
                if (size < 2 || pos + size > length) break;
                if ([0xc0, 0xc1, 0xc2, 0xc3, 0xc5, 0xc6, 0xc7, 0xc9, 0xca, 0xcb, 0xcd, 0xce, 0xcf].includes(marker) && size >= 8) {
                    return [data.getUint16(pos + 5), data.getUint16(pos + 3)];
                }
                pos += size;
            }
        }
        if (mime === 'image/webp' && length >= 30 && ascii(0, 4) === 'RIFF' && ascii(8, 4) === 'WEBP' && data.getUint32(4, true) + 8 === length) {
            const kind = ascii(12, 4);
            if (kind === 'VP8X') {
                if (data.getUint32(16, true) !== 10 || (data.getUint8(20) & 2)) throw new Error('WebP animasi tidak didukung. Pilih foto statis.');
                const uint24 = (offset) => data.getUint8(offset) + (data.getUint8(offset + 1) << 8) + (data.getUint8(offset + 2) << 16);
                return [uint24(24) + 1, uint24(27) + 1];
            }
            if (kind === 'VP8 ' && ascii(23, 3) === '\x9d\x01\x2a') return [data.getUint16(26, true) & 0x3fff, data.getUint16(28, true) & 0x3fff];
            if (kind === 'VP8L' && data.getUint8(20) === 0x2f) {
                const bits = data.getUint32(21, true);
                return [(bits & 0x3fff) + 1, ((bits >>> 14) & 0x3fff) + 1];
            }
        }
        throw new Error('Isi berkas bukan JPG, PNG, atau WebP yang valid. Pilih foto lain.');
    }

    function checkSize(width, height) {
        if (!Number.isInteger(width) || !Number.isInteger(height) || width < 1 || height < 1) throw new Error('Ukuran foto tidak valid. Pilih foto lain.');
        if (width > 12000 || height > 12000 || width * height > 36000000) throw new Error('Foto terlalu besar: maksimum 36 megapiksel dan sisi 12.000 px. Perkecil foto lalu coba lagi.');
    }

    async function decodePhoto(file, valid = () => true) {
        if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) throw new Error('Format tidak didukung. Gunakan JPG, PNG, atau WebP, bukan HEIC / GIF.');
        if (!file.size || file.size > 12 * 1024 * 1024) throw new Error('Ukuran berkas harus lebih dari 0 dan maksimal 12 MB.');
        const buffer = await file.arrayBuffer();
        if (!valid()) return null;
        checkSize(...imageSize(buffer, file.type));
        let image = null;
        let url = null;
        try {
            if (typeof createImageBitmap === 'function') {
                image = await createImageBitmap(file, { imageOrientation: 'from-image' });
            } else {
                url = URL.createObjectURL(file);
                image = new Image();
                await new Promise((resolve, reject) => {
                    image.onload = resolve;
                    image.onerror = () => reject(new Error('Foto tidak dapat dibaca. Berkas mungkin rusak atau format tidak didukung browser.'));
                    image.src = url;
                });
            }
            if (!valid()) return null;
            const width = image.naturalWidth || image.width;
            const height = image.naturalHeight || image.height;
            checkSize(width, height);
            const canvas = document.createElement('canvas');
            const factor = Math.min(1, 1800 / Math.max(width, height));
            canvas.width = Math.max(1, Math.round(width * factor));
            canvas.height = Math.max(1, Math.round(height * factor));
            context(canvas).drawImage(image, 0, 0, canvas.width, canvas.height);
            return canvas;
        } finally {
            if (image && typeof image.close === 'function') image.close();
            if (url) URL.revokeObjectURL(url);
        }
    }


    window.ActStationBoothMedia = { decodePhoto };
})();
