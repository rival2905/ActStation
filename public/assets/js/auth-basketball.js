document.querySelectorAll('[data-auth-basketball]').forEach((game) => {
    const aim = game.querySelector('input[type="range"]');
    const answer = game.querySelector('[name="shot_aim"]');
    const shoot = game.querySelector('[data-shoot]');
    const path = game.querySelector('[data-aim-path]');
    const ball = game.querySelector('[data-ball]');
    const status = game.querySelector('[data-shot-status]');
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const hoop = game.querySelector('[data-hoop]').transform.baseVal.getItem(0).matrix.e;
    let busy = false;

    const preview = () => {
        const x = aim.valueAsNumber * 3.2;
        path.setAttribute('d', `M160 145 Q${(160 + x) / 2} -70 ${x} 67`);
        ball.setAttribute('transform', 'translate(160 145)');
        answer.value = '';
        status.textContent = '';
    };

    aim.addEventListener('input', preview);
    shoot.addEventListener('click', () => {
        if (busy || answer.value !== '') return;
        busy = true;
        aim.disabled = true;
        shoot.setAttribute('aria-disabled', 'true');
        status.textContent = '';

        const value = aim.valueAsNumber;
        const hit = Math.abs(value - hoop / 3.2) <= Number(game.dataset.tolerance) + 0.00001;
        const x = value * 3.2;
        const length = path.getTotalLength();
        const start = performance.now();

        const frame = (now) => {
            if (!busy) return;
            const progress = reducedMotion.matches || document.hidden ? 1 : Math.max(0, Math.min(1, (now - start) / 620));
            const point = path.getPointAtLength(length * Math.min(1, progress / 0.82));
            const y = point.y + Math.max(0, (progress - 0.82) / 0.18) ** 2 * (hit ? 30 : 76);
            ball.setAttribute('transform', `translate(${point.x} ${y}) rotate(${progress * 270})`);
            if (progress < 1) {
                requestAnimationFrame(frame);
                return;
            }

            busy = false;
            if (hit) {
                answer.value = String(value);
                status.textContent = 'Masuk! Sekarang kirim formulir.';
            } else {
                ball.setAttribute('transform', 'translate(160 145)');
                aim.disabled = false;
                shoot.removeAttribute('aria-disabled');
                status.textContent = x < hoop ? 'Belum masuk. Geser sedikit ke kanan lalu coba lagi.' : 'Belum masuk. Geser sedikit ke kiri lalu coba lagi.';
            }
        };

        if (reducedMotion.matches || document.hidden) frame(start);
        else requestAnimationFrame(frame);
    });

    const dragArea = game.querySelector('[data-drag-ball]');
    let drag = null;
    const setDirection = (event) => {
        const court = ball.ownerSVGElement.getBoundingClientRect();
        aim.value = Math.round((event.clientX - court.left) * 100 / court.width);
        preview();
    };

    dragArea.addEventListener('pointerdown', (event) => {
        if (busy || answer.value !== '' || !event.isPrimary || event.button !== 0) return;
        drag = { id: event.pointerId, x: event.clientX, y: event.clientY };
        dragArea.setPointerCapture(event.pointerId);
    });
    dragArea.addEventListener('pointermove', (event) => {
        if (drag?.id === event.pointerId) setDirection(event);
    });
    dragArea.addEventListener('pointerup', (event) => {
        if (drag?.id !== event.pointerId) return;
        const moved = Math.hypot(event.clientX - drag.x, event.clientY - drag.y) >= 10;
        drag = null;
        if (moved) {
            setDirection(event);
            shoot.click();
        }
    });
    dragArea.addEventListener('lostpointercapture', () => { drag = null; });

    window.addEventListener('pageshow', (event) => {
        if (!event.persisted) return;
        busy = false;
        aim.disabled = false;
        shoot.removeAttribute('aria-disabled');
        preview();
    });
    preview();
});
