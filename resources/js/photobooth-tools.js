import qrcode from 'qrcode-generator';

const status = document.getElementById('photobooth-tools-status');

if (status) {
    document.addEventListener('click', async (event) => {
        const button = event.target.closest('button[data-photobooth-copy], button[data-photobooth-qr]');
        if (!button) return;
        const input = document.getElementById(button.dataset.photoboothCopy || button.dataset.photoboothQr);
        if (button.hasAttribute('data-photobooth-copy')) {
            try {
                await navigator.clipboard.writeText(input.value);
                button.textContent = status.textContent = 'Link disalin';
            } catch {
                input.select();
                button.textContent = status.textContent = 'Salin manual';
            }
            return;
        }

        try {
            const qr = qrcode(0, 'M');
            qr.addData(input.value);
            qr.make();
            const blob = new Blob([qr.createSvgTag(8, 32)], { type: 'image/svg+xml' });
            const url = URL.createObjectURL(blob);
            const link = document.createElement('a');
            link.href = url;
            link.download = `photobooth-${input.id.split('-').at(-1)}.svg`;
            link.click();
            setTimeout(() => URL.revokeObjectURL(url), 30_000);
            status.textContent = 'QR siap diunduh.';
        } catch {
            status.textContent = 'QR gagal dibuat. Gunakan Salin Link.';
            button.textContent = 'QR gagal. Coba lagi';
        }
    });
}
