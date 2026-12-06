'use strict';

const scheduleMotion = matchMedia('(prefers-reduced-motion: reduce)');

for (const calendar of document.querySelectorAll('[data-showtime-calendar]')) {
    const track = calendar.querySelector('[data-calendar-track]');
    const previous = calendar.querySelector('[data-calendar-prev]');
    const next = calendar.querySelector('[data-calendar-next]');
    const days = [...track.querySelectorAll('[data-date]')];
    const selected = track.querySelector('[aria-current="date"]');
    if (selected) {
        const end = selected.offsetLeft - days[0].offsetLeft + selected.offsetWidth;
        if (end > track.clientWidth) track.scrollLeft = end - track.clientWidth + selected.offsetWidth;
    }
    const behavior = () => scheduleMotion.matches ? 'instant' : 'smooth';
    function updateArrows() {
        const remaining = track.scrollWidth - track.clientWidth;
        previous.hidden = next.hidden = remaining < 3;
        previous.disabled = track.scrollLeft < 3;
        next.disabled = remaining - track.scrollLeft < 3;
    }
    function step(direction) {
        track.scrollBy({ left: direction * track.clientWidth * .8, behavior: behavior() });
    }
    previous.addEventListener('click', () => step(-1));
    next.addEventListener('click', () => step(1));
    track.addEventListener('scroll', updateArrows, { passive: true });
    new ResizeObserver(updateArrows).observe(track);
    track.addEventListener('keydown', event => {
        const index = days.indexOf(event.target);
        if (index < 0) return;
        const destination = { ArrowLeft: index - 1, ArrowRight: index + 1, Home: 0, End: days.length - 1 }[event.key];
        if (destination === undefined) return;
        event.preventDefault();
        const link = days[Math.min(days.length - 1, Math.max(0, destination))];
        link.focus({ preventScroll: true });
        const left = link.offsetLeft - days[0].offsetLeft;
        if (left < track.scrollLeft || left + link.offsetWidth > track.scrollLeft + track.clientWidth) {
            track.scrollTo({ left, behavior: behavior() });
        }
    });
}

for (const slot of document.querySelectorAll('[data-slot]')) {
    const details = slot.querySelector('[data-slot-details]');
    const button = details.querySelector('summary');
    let hovering = false;
    let pinned = false;

    function close() {
        pinned = false;
        details.open = false;
    }

    button.addEventListener('click', event => {
        event.preventDefault();
        pinned = !pinned;
        details.open = pinned;
    });
    slot.addEventListener('pointerenter', event => {
        if (event.pointerType !== 'mouse') return;
        hovering = true;
        details.open = true;
    });
    slot.addEventListener('pointerleave', () => {
        hovering = false;
        if (!pinned && !slot.contains(document.activeElement)) close();
    });
    slot.addEventListener('focusin', event => {
        if (event.target.matches('.schedule-book')) details.open = true;
    });
    slot.addEventListener('focusout', event => {
        if (!pinned && !hovering && !slot.contains(event.relatedTarget)) close();
    });
    slot.addEventListener('keydown', event => {
        if (event.key === 'Escape' && details.open) {
            event.preventDefault();
            close();
        }
    });
}
