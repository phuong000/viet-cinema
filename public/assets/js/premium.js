'use strict';

const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');

for (const hero of document.querySelectorAll('[data-carousel]')) {
    const controls = hero.querySelector('[data-carousel-controls]');
    if (!controls) continue;
    const content = hero.querySelector('[data-carousel-content]');
    const slides = [...hero.querySelectorAll('[data-slide-template]')];
    const buttons = [...hero.querySelectorAll('[data-slide]')];
    const status = hero.querySelector('[data-slide-status]');
    const toggle = hero.querySelector('[data-slide-toggle]');
    const progress = hero.querySelector('[data-slide-progress]');
    const interval = 6000;
    let active = 0;
    let paused = reducedMotion.matches;
    let hovering = false;
    let visible = true;
    let touch;
    let animation;

    function playWhenReady() {
        if (!animation) return;
        if (paused || hovering || !visible || document.hidden || hero.contains(document.activeElement)) {
            animation.pause();
        } else {
            animation.play();
        }
    }

    function restartProgress() {
        animation?.cancel();
        animation = progress.animate([{ transform: 'scaleX(0)' }, { transform: 'scaleX(1)' }], { duration: interval, fill: 'both' });
        animation.onfinish = () => show(active + 1);
        playWhenReady();
    }

    function show(index, announce = false) {
        active = (index + slides.length) % slides.length;
        content.replaceChildren(slides[active].content.cloneNode(true));
        buttons.forEach((button, position) => {
            if (position === active) button.setAttribute('aria-current', 'true');
            else button.removeAttribute('aria-current');
        });
        if (announce) status.textContent = buttons[active].getAttribute('aria-label');
        restartProgress();
    }

    function setPaused(value) {
        paused = value;
        toggle.setAttribute('aria-label', paused ? 'Phát banner tự động' : 'Tạm dừng chuyển banner');
        toggle.firstElementChild.textContent = paused ? '▷' : 'Ⅱ';
        playWhenReady();
    }

    controls.hidden = false;
    setPaused(paused);
    restartProgress();
    controls.addEventListener('click', event => {
        const step = event.target.closest('[data-slide-step]');
        const dot = event.target.closest('[data-slide]');
        if (step) show(active + Number(step.dataset.slideStep), true);
        if (dot) show(Number(dot.dataset.slide), true);
    });
    controls.addEventListener('keydown', event => {
        if (!['ArrowLeft', 'ArrowRight'].includes(event.key)) return;
        event.preventDefault();
        show(active + (event.key === 'ArrowRight' ? 1 : -1), true);
        buttons[active].focus();
    });
    toggle.addEventListener('click', () => setPaused(!paused));
    document.addEventListener('click', event => { if (event.target.closest('[data-trailer]')) setPaused(true); });
    hero.addEventListener('pointerenter', event => {
        if (event.pointerType === 'mouse') { hovering = true; playWhenReady(); }
    });
    hero.addEventListener('pointerleave', event => {
        if (event.pointerType === 'mouse') { hovering = false; playWhenReady(); }
    });
    hero.addEventListener('focusin', playWhenReady);
    hero.addEventListener('focusout', () => queueMicrotask(playWhenReady));
    document.addEventListener('visibilitychange', playWhenReady);
    reducedMotion.addEventListener('change', event => { if (event.matches) setPaused(true); });
    new IntersectionObserver(([entry]) => {
        visible = entry.isIntersecting;
        playWhenReady();
    }).observe(hero);
    hero.addEventListener('touchstart', event => {
        const point = event.touches[0];
        touch = [point.clientX, point.clientY];
    }, { passive: true });
    hero.addEventListener('touchend', event => {
        if (!touch) return;
        const point = event.changedTouches[0];
        const dx = point.clientX - touch[0];
        const dy = point.clientY - touch[1];
        if (Math.abs(dx) > 52 && Math.abs(dx) > Math.abs(dy) * 1.4) show(active + (dx < 0 ? 1 : -1), true);
        touch = null;
    }, { passive: true });
}

for (const rail of document.querySelectorAll('[data-premium-rail]')) {
    const track = rail.querySelector('[data-rail-track]');
    if (!track) continue;
    const previous = rail.querySelector('[data-rail-prev]');
    const next = rail.querySelector('[data-rail-next]');
    function updateControls() {
        const remaining = track.scrollWidth - track.clientWidth;
        previous.hidden = next.hidden = remaining < 3;
        previous.disabled = track.scrollLeft < 3;
        next.disabled = track.scrollLeft >= remaining - 3;
    }
    function step(direction) {
        track.scrollBy({ left: direction * track.clientWidth * .83, behavior: reducedMotion.matches ? 'instant' : 'smooth' });
    }
    previous.addEventListener('click', () => step(-1));
    next.addEventListener('click', () => step(1));
    track.addEventListener('scroll', updateControls, { passive: true });
    new ResizeObserver(updateControls).observe(track);
}

const search = document.querySelector('[data-premium-search]');
if (search) {
    const input = search.elements.q;
    const list = search.querySelector('[role=listbox]');
    const status = search.querySelector('[data-suggestions-status]');
    let active = -1;
    let options = [];
    let pending;
    let timer;
    input.setAttribute('role', 'combobox');
    input.setAttribute('aria-autocomplete', 'list');
    input.setAttribute('aria-controls', list.id);
    input.setAttribute('aria-expanded', 'false');

    function close() {
        clearTimeout(timer);
        pending?.abort();
        list.hidden = true;
        active = -1;
        input.removeAttribute('aria-activedescendant');
        input.setAttribute('aria-expanded', 'false');
        status.textContent = '';
        list.replaceChildren();
        options = [];
    }
    function render(items) {
        options = items.filter(item => typeof item.url === 'string' && /^\/movies(?:\/\d+|\?category=\d+)$/.test(item.url));
        const nodes = options.map((item, index) => {
            const li = document.createElement('li');
            li.id = 'movie-suggestion-' + index;
            li.setAttribute('role', 'option');
            li.setAttribute('aria-selected', 'false');
            const link = document.createElement('a');
            link.href = item.url;
            link.tabIndex = -1;
            if (typeof item.image === 'string' && item.image.startsWith('/') && !item.image.startsWith('//')) {
                const img = document.createElement('img');
                img.src = item.image;
                img.alt = '';
                img.width = 32;
                img.height = 44;
                link.append(img);
            }
            const label = document.createElement('span');
            label.textContent = item.label;
            const kind = document.createElement('small');
            kind.textContent = item.kind;
            label.append(kind);
            link.append(label);
            li.append(link);
            return li;
        });
        list.replaceChildren(...nodes);
        list.hidden = options.length === 0;
        input.setAttribute('aria-expanded', String(options.length > 0));
        status.textContent = options.length ? options.length + ' gợi ý' : '';
    }

    input.addEventListener('input', () => {
        close();
        const term = input.value.trim();
        if ([...term].length < 2 || [...term].length > 60) return;
        timer = setTimeout(async () => {
            const request = new AbortController();
            pending = request;
            try {
                const response = await fetch('/movies/suggestions?q=' + encodeURIComponent(term), { signal: request.signal });
                if (!response.ok) return;
                const data = await response.json();
                if (!request.signal.aborted && input.value.trim() === term && search.contains(document.activeElement)) render(data.items);
            } catch {}
        }, 230);
    });
    input.addEventListener('keydown', event => {
        if (event.key === 'Escape') { close(); return; }
        if (list.hidden || !options.length) return;
        if (event.key === 'Enter' && active >= 0) {
            event.preventDefault();
            location.assign(options[active].url);
        }
        if (!['ArrowDown', 'ArrowUp'].includes(event.key)) return;
        event.preventDefault();
        active = active < 0 ? (event.key === 'ArrowDown' ? 0 : options.length - 1)
            : (active + (event.key === 'ArrowDown' ? 1 : -1) + options.length) % options.length;
        [...list.children].forEach((item, index) => item.setAttribute('aria-selected', String(index === active)));
        input.setAttribute('aria-activedescendant', list.children[active].id);
    });
    search.addEventListener('focusout', event => { if (!search.contains(event.relatedTarget)) close(); });
    list.addEventListener('mousedown', event => { if (event.target.closest('a')) event.preventDefault(); });
    document.addEventListener('pointerdown', event => { if (!search.contains(event.target)) close(); });
}

function replaceBrokenArtwork(img) {
    const fallback = img.dataset.imageFallback || '/assets/images/cinema-backdrop.webp';
    if (img.hasAttribute('data-poster-placeholder') || img.src === new URL(fallback, location.href).href) {
        img.hidden = true;
        img.closest('.poster')?.classList.remove('poster-with-image');
        return;
    }
    img.removeAttribute('srcset');
    img.removeAttribute('sizes');
    img.src = fallback;
}

document.addEventListener('error', event => {
    if (event.target.matches?.('[data-premium-image]')) replaceBrokenArtwork(event.target);
}, true);
for (const img of document.querySelectorAll('[data-premium-image]')) {
    if (img.complete && img.naturalWidth === 0) replaceBrokenArtwork(img);
}
