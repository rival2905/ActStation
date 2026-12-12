document.querySelectorAll('[data-sports-rotation]').forEach((puzzle) => {
    const slider = puzzle.querySelector('[name="rotation_answer"]');
    const image = puzzle.querySelector('img');
    const update = () => { image.style.transform = `rotate(${slider.value}deg)`; };

    slider.addEventListener('input', update);
    window.addEventListener('pageshow', update);
    update();
});
