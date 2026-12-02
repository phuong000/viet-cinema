'use strict';

document.querySelectorAll('[data-carousel]').forEach(carousel => {
    const controls = carousel.querySelector('[data-carousel-controls]');
    if (!controls) return;

    const content = carousel.querySelector('[data-carousel-content]');
    const slides = [...carousel.querySelectorAll('[data-slide-template]')];
    const buttons = [...controls.querySelectorAll('[data-slide]')];
    const status = controls.querySelector('[data-slide-status]');
    let active = 0;

    function show(index) {
        active = (index + slides.length) % slides.length;
        content.replaceChildren(slides[active].content.cloneNode(true));
        buttons.forEach((button, position) => {
            if (position === active) button.setAttribute('aria-current', 'true');
            else button.removeAttribute('aria-current');
        });
        status.textContent = buttons[active].getAttribute('aria-label');
    }

    controls.hidden = false;
    controls.addEventListener('click', event => {
        const step = event.target.closest('[data-slide-step]');
        const dot = event.target.closest('[data-slide]');
        if (step) show(active + Number(step.dataset.slideStep));
        if (dot) show(Number(dot.dataset.slide));
    });
    controls.addEventListener('keydown', event => {
        if (!['ArrowLeft', 'ArrowRight'].includes(event.key)) return;
        event.preventDefault();
        show(active + (event.key === 'ArrowRight' ? 1 : -1));
        buttons[active].focus();
    });
});

document.querySelectorAll('[data-quick-book]').forEach(form => {
    const movie = form.elements.movie;
    const day = form.elements.day;
    function updateDays() {
        [...day.options].forEach(option => {
            option.hidden = Boolean(movie.value && option.value && !option.dataset.movies.split(' ').includes(movie.value));
            option.disabled = option.hidden;
        });
        if (day.selectedOptions[0]?.disabled) day.value = '';
    }
    movie.addEventListener('change', updateDays);
    updateDays();
});

function showImageFallback(image) {
    image.hidden = true;
}
document.addEventListener('error', event => {
    if (event.target.matches?.('.poster img, .hero-art img, .detail-art img')) showImageFallback(event.target);
}, true);
document.querySelectorAll('.poster img, .hero-art img, .detail-art img').forEach(image => {
    if (image.complete && image.naturalWidth === 0) showImageFallback(image);
});
