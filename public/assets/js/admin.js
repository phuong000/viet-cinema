'use strict';

const manualConfirmation = document.querySelector('[data-manual-confirmation]');
if (manualConfirmation && typeof manualConfirmation.showModal === 'function') {
    const openConfirmation = document.querySelector('[data-open-manual-confirmation]');
    const cancelConfirmation = manualConfirmation.querySelector('[data-cancel-manual-confirmation]');
    manualConfirmation.close();
    openConfirmation.hidden = false;
    cancelConfirmation.hidden = false;
    openConfirmation.addEventListener('click', () => manualConfirmation.showModal());
    cancelConfirmation.addEventListener('click', () => manualConfirmation.close());
    if (manualConfirmation.hasAttribute('data-reopen')) manualConfirmation.showModal();
}

const sidebar = document.querySelector('#admin-sidebar');
const drawerToggle = document.querySelector('[data-admin-toggle]');
if (sidebar && drawerToggle) {
    const shell = document.querySelector('.admin-shell');
    const collapse = sidebar.querySelector('[data-admin-collapse]');
    const close = [...document.querySelectorAll('[data-admin-close]')];
    const groups = [...sidebar.querySelectorAll('[data-admin-group]')];
    const narrow = matchMedia('(max-width: 980px)');
    const storage = {
        read(key) { try { return localStorage.getItem(key); } catch { return null; } },
        write(key, value) { try { localStorage.setItem(key, value); } catch {} },
    };

    function setCollapsed(value) {
        document.body.classList.toggle('admin-collapsed', value);
        collapse.setAttribute('aria-pressed', String(value));
        collapse.setAttribute('aria-label', value ? 'Mở rộng sidebar' : 'Thu gọn sidebar');
        storage.write('vietcinema.admin.collapsed', String(value));
    }

    function setDrawer(open, restoreFocus = true) {
        if (!narrow.matches) open = false;
        const wasOpen = document.body.classList.contains('admin-drawer-open');
        document.body.classList.toggle('admin-drawer-open', open);
        drawerToggle.setAttribute('aria-expanded', String(open));
        drawerToggle.setAttribute('aria-label', open ? 'Đóng menu quản trị' : 'Mở menu quản trị');
        shell.inert = open;
        if (open) sidebar.querySelector('[data-admin-close]').focus();
        else if (wasOpen && restoreFocus) drawerToggle.focus();
    }

    document.body.classList.add('admin-enhanced');
    drawerToggle.hidden = false;
    collapse.hidden = false;
    for (const button of close) {
        button.hidden = false;
        button.addEventListener('click', () => setDrawer(false));
    }
    setCollapsed(storage.read('vietcinema.admin.collapsed') === 'true');
    collapse.addEventListener('click', () => setCollapsed(!document.body.classList.contains('admin-collapsed')));
    drawerToggle.addEventListener('click', () => setDrawer(true));
    narrow.addEventListener('change', () => setDrawer(false, false));

    const expanded = groups.find(group => group.hasAttribute('data-current-group'))
        ?? groups.find(group => group.dataset.adminGroup === storage.read('vietcinema.admin.group'));
    if (expanded) expanded.open = true;
    for (const group of groups) {
        group.addEventListener('toggle', () => {
            if (group.open) {
                for (const other of groups) {
                    if (other !== group) other.open = false;
                }
                storage.write('vietcinema.admin.group', group.dataset.adminGroup);
            } else if (groups.every(other => !other.open)) {
                storage.write('vietcinema.admin.group', '');
            }
        });
        group.querySelector('summary').addEventListener('click', event => {
            if (narrow.matches || !document.body.classList.contains('admin-collapsed')) return;
            event.preventDefault();
            setCollapsed(false);
            group.open = true;
        });
    }
    document.addEventListener('keydown', event => {
        if (!document.body.classList.contains('admin-drawer-open')) return;
        if (event.key === 'Escape') setDrawer(false);
        if (event.key !== 'Tab') return;
        const stops = [...sidebar.querySelectorAll('a, summary, button')].filter(item => item.getClientRects().length);
        const first = stops[0];
        const last = stops.at(-1);
        if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
        }
    });
}

document.querySelectorAll('[data-revenue]').forEach(plot => {
    const data = JSON.parse(plot.dataset.revenue);
    const canvas = plot.querySelector('canvas');
    const context = canvas.getContext('2d');
    if (!context) return;
    const muted = '#94a3b8';
    const compact = new Intl.NumberFormat('vi-VN', { notation: 'compact', maximumFractionDigits: 1 });
    const highest = Math.max(0, ...data.map(point => point[0]));
    const magnitude = 10 ** Math.floor(Math.log10(Math.max(1, highest) / 4));
    const step = Math.max(1, Math.ceil(highest / 4 / magnitude) * magnitude);
    canvas.hidden = false;
    plot.querySelector('.chart-fallback').hidden = true;

    function draw() {
        const { width, height } = canvas.getBoundingClientRect();
        if (!width || !height) return;
        const scale = window.devicePixelRatio || 1;
        canvas.width = Math.round(width * scale);
        canvas.height = Math.round(height * scale);
        context.setTransform(scale, 0, 0, scale, 0, 0);
        const bounds = { left: width < 350 ? 34 : 47, right: width - 17, top: 13, bottom: height - 27 };
        const y = value => bounds.bottom - (bounds.bottom - bounds.top) * value / (step * 4);
        const x = index => bounds.left + (bounds.right - bounds.left) * index / Math.max(1, data.length - 1);
        context.font = '10px Inter, sans-serif';
        context.fillStyle = muted;
        context.textAlign = 'right';
        for (let tick = 0; tick <= 4; tick++) {
            const line = y(tick * step);
            context.strokeStyle = '#2a3447';
            context.setLineDash([2, 4]);
            context.beginPath();
            context.moveTo(bounds.left, line);
            context.lineTo(bounds.right, line);
            context.stroke();
            if (highest || tick === 0) context.fillText(compact.format(tick * step), bounds.left - 6, line + 3);
        }
        context.setLineDash([]);
        context.textAlign = 'center';
        const labelEvery = Math.max(1, Math.ceil(data.length / Math.max(3, Math.floor(width / 62))));
        data.forEach((point, index) => {
            if ((index % labelEvery === 0 && index < data.length - labelEvery) || index === data.length - 1) {
                context.fillText(point[2], x(index), height - 6);
            }
        });
        for (const [column, color, fill] of [[0, '#e50914', '#82182165'], [1, '#f5b700', '#a773132d']]) {
            const trace = () => data.forEach((point, index) => index === 0 ? context.moveTo(x(index), y(point[column]))
                : context.lineTo(x(index), y(point[column])));
            const gradient = context.createLinearGradient(0, bounds.top, 0, bounds.bottom);
            gradient.addColorStop(0, fill);
            gradient.addColorStop(1, '#0b0e1400');
            context.beginPath();
            trace();
            context.lineTo(bounds.right, bounds.bottom);
            context.lineTo(bounds.left, bounds.bottom);
            context.closePath();
            context.fillStyle = gradient;
            context.fill();
            context.beginPath();
            trace();
            context.strokeStyle = color;
            context.lineWidth = 2.5;
            context.lineJoin = 'round';
            context.stroke();
            context.lineWidth = 1;
            context.fillStyle = color;
            if (data.length <= 14) {
                data.forEach((point, index) => {
                    if (!point[column]) return;
                    context.beginPath();
                    context.arc(x(index), y(point[column]), 3, 0, Math.PI * 2);
                    context.fill();
                });
            }
        }
    }
    new ResizeObserver(draw).observe(canvas);
    document.fonts.ready.then(draw);
});

document.querySelectorAll('[data-admin-table]').forEach(section => {
    const toggleFilters = section.querySelector('[data-dt-filter-toggle]');
    const filterOptions = section.querySelector('[data-dt-filter-options]');
    const mobile = matchMedia('(max-width: 600px)');
    function setFilterOptions(open) {
        filterOptions.hidden = !open;
        toggleFilters.setAttribute('aria-expanded', String(open));
    }
    toggleFilters.hidden = false;
    setFilterOptions(!mobile.matches);
    mobile.addEventListener('change', () => setFilterOptions(!mobile.matches));
    toggleFilters.addEventListener('click', () => setFilterOptions(filterOptions.hidden));

    const columnMenu = section.querySelector('[data-dt-columns]');
    const choices = Array.from(section.querySelectorAll('[data-dt-column-choice]'));
    const cells = Array.from(section.querySelectorAll('[data-dt-column]'));
    if (columnMenu) {
        const key = 'vietcinema.admin.columns.' + section.dataset.adminTable;
        function applyColumns(save) {
            const visible = choices.filter(choice => choice.checked);
            const hidden = new Set(choices.filter(choice => !choice.checked).map(choice => choice.dataset.dtColumnChoice));
            choices.forEach(choice => { choice.disabled = choice.checked && visible.length === 1; });
            cells.forEach(cell => { cell.hidden = hidden.has(cell.dataset.dtColumn); });
            if (save) {
                try { localStorage.setItem(key, JSON.stringify([...hidden])); } catch {}
            }
        }

        try {
            const saved = JSON.parse(localStorage.getItem(key));
            if (Array.isArray(saved)) choices.forEach(choice => { choice.checked = !saved.includes(choice.dataset.dtColumnChoice); });
        } catch {}
        if (choices.every(choice => !choice.checked)) choices[0].checked = true;
        choices.forEach(choice => choice.addEventListener('change', () => applyColumns(true)));
        columnMenu.querySelector('[data-dt-reset-columns]').addEventListener('click', () => {
            choices.forEach(choice => { choice.checked = true; });
            applyColumns(true);
        });
        columnMenu.hidden = false;
        applyColumns(false);
    }

    const drawer = section.querySelector('[data-dt-drawer]');
    if (drawer && typeof drawer.showModal === 'function') {
        const close = drawer.querySelector('[data-dt-close]');
        const content = drawer.querySelector('[data-dt-details]');
        let opener;
        for (const button of section.querySelectorAll('[data-dt-open]')) {
            button.hidden = false;
            button.addEventListener('click', () => {
                opener = button;
                const fields = [...button.closest('[data-dt-row]').querySelectorAll('[data-dt-label]')];
                content.replaceChildren(...fields.flatMap(cell => {
                    const title = document.createElement('dt');
                    const value = document.createElement('dd');
                    title.textContent = cell.dataset.dtLabel;
                    value.append(...[...cell.childNodes].map(node => node.cloneNode(true)));
                    return [title, value];
                }));
                drawer.showModal();
                close.focus();
            });
        }
        close.addEventListener('click', () => drawer.close());
        drawer.addEventListener('click', event => { if (event.target === drawer) drawer.close(); });
        drawer.addEventListener('close', () => opener?.focus());
    }
});

document.querySelectorAll('.dt-columns, .dt-more').forEach(menu => {
    menu.addEventListener('keydown', event => {
        if (event.key === 'Escape' && menu.open) {
            menu.open = false;
            menu.querySelector('summary').focus();
        }
    });
});

document.querySelectorAll('[data-admin-confirm]').forEach(form => {
    form.addEventListener('submit', event => {
        if (!window.confirm(form.dataset.adminConfirm)) event.preventDefault();
    });
});

function restoreTableImage(image) {
    image.removeAttribute('srcset');
    image.removeAttribute('sizes');
    image.src = image.dataset.dtFallback;
    delete image.dataset.dtFallback;
}
document.addEventListener('error', event => {
    if (event.target.matches?.('img[data-dt-fallback]')) restoreTableImage(event.target);
}, true);
document.querySelectorAll('img[data-dt-fallback]').forEach(image => {
    if (image.complete && image.naturalWidth === 0) restoreTableImage(image);
});

const comboPreview = document.querySelector('[data-admin-combo-preview]');
if (comboPreview) {
    const fields = comboPreview.closest('form').elements;
    const fallback = comboPreview.dataset.previewFallback;
    const initial = { url: fields.hinh_anh.value, name: fields.ten_combo.value, recipe: fields.mo_ta.value, image: comboPreview.src };
    for (const field of [fields.hinh_anh, fields.ten_combo, fields.mo_ta]) {
        field.addEventListener('change', () => {
            const value = fields.hinh_anh.value.trim();
            const local = /^\/assets\/images\/(?:combos\/[a-z0-9_-]+|rich\/combos\/(?:0[1-9]|1[0-9]|20))\.webp$/.test(value);
            let https = false;
            try {
                const url = new URL(value);
                https = url.protocol === 'https:' && !url.username && !url.password && !value.includes('\\');
            } catch {}
            const original = value === initial.url && fields.ten_combo.value === initial.name && fields.mo_ta.value === initial.recipe;
            const image = original ? initial.image : (local || https ? value : fallback);
            comboPreview.dataset.dtFallback = fallback;
            comboPreview.src = image;
        });
    }
}
