'use strict';

document.querySelectorAll('[data-quick-book]').forEach(form => {
    const movie = form.elements.movie;
    const day = form.elements.day;
    const showtime = form.elements.showtime;
    const choices = JSON.parse(form.querySelector('[data-quick-choices]').textContent);
    const placeholder = showtime.options[0];
    const names = new Map([...movie.options].map(option => [option.value, option.textContent]));
    function updateShowtimes() {
        const previous = showtime.value;
        const matches = choices.filter(([, film, date]) => (!movie.value || film === movie.value) && (!day.value || date === day.value));
        const options = matches.map(([id, film, date, time]) => {
            const label = [movie.value ? '' : names.get(film), day.value ? '' : date.split('-').slice(1).reverse().join('/'), time]
                .filter(Boolean).join(' · ');
            const option = new Option(label, id);
            option.dataset.movie = film;
            option.dataset.day = date;
            return option;
        });
        showtime.replaceChildren(placeholder, ...options);
        showtime.value = matches.some(([id]) => id === previous) ? previous : '';
    }
    function updateDays() {
        [...day.options].forEach(option => {
            option.hidden = Boolean(movie.value && option.value && !option.dataset.movies.split(' ').includes(movie.value));
            option.disabled = option.hidden;
        });
        if (day.selectedOptions[0]?.disabled) day.value = '';
        updateShowtimes();
    }
    movie.addEventListener('change', updateDays);
    day.addEventListener('change', updateShowtimes);
    updateDays();
});

document.querySelectorAll('[data-movie-tabs]').forEach(section => {
    const navigation = section.querySelector('[role=tablist]');
    const tabs = [...navigation.querySelectorAll('[role=tab]')];
    function select(index, focus = false) {
        tabs.forEach((tab, position) => {
            const current = position === index;
            tab.setAttribute('aria-selected', String(current));
            tab.tabIndex = current ? 0 : -1;
            const panel = document.getElementById(tab.getAttribute('aria-controls'));
            panel.setAttribute('role', 'tabpanel');
            panel.setAttribute('aria-labelledby', tab.id);
            panel.hidden = !current;
        });
        if (focus) tabs[index].focus();
    }
    tabs.forEach((tab, index) => {
        tab.addEventListener('click', () => select(index));
        tab.addEventListener('keydown', event => {
            const next = { ArrowLeft: (index + tabs.length - 1) % tabs.length, ArrowRight: (index + 1) % tabs.length,
                Home: 0, End: tabs.length - 1 }[event.key];
            if (next === undefined) return;
            event.preventDefault();
            select(next, true);
        });
    });
    navigation.hidden = false;
    select(0);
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
