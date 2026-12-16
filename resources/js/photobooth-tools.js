import qrcode from 'qrcode-generator';

const status = document.getElementById('photobooth-tools-status');

const settings = document.getElementById('studio-settings');
if (settings) {
    const { template, caption } = settings.elements;
    const choices = [...settings.querySelectorAll('[data-studio-option]')];
    const search = document.getElementById('studio-search');
    const selection = document.getElementById('studio-selection');
    const canvas = document.getElementById('studio-sample');
    const count = () => {
        const n = settings.querySelectorAll('[data-studio-option] :checked').length;
        selection.textContent = n ? '(' + n + ' dipilih)' : '(semua)';
    };
    search.addEventListener('input', () => {
        const term = search.value.trim().toLowerCase();
        for (const choice of choices) choice.hidden = !choice.textContent.toLowerCase().includes(term);
    });
    settings.addEventListener('change', count);
    count();
    import('./photobooth/templates/index.js').then(({frames, render}) => {
        const draw = () => render(canvas, {
            frame: frames.find(f => f.id === template.value), caption: caption.value,
        });
        template.addEventListener('change', draw);
        caption.addEventListener('input', draw);
        draw();
    }).catch(() => { canvas.hidden = true; });
}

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
