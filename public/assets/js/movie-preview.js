'use strict';

(() => {
    const cards = [...document.querySelectorAll('[data-movie-preview]')];
    if (!cards.length) return;

    const panel = document.getElementById('movie-hover-panel');
    const sheet = document.getElementById('movie-preview-sheet');
    const desktop = matchMedia('(min-width: 768px) and (any-hover: hover) and (any-pointer: fine)');
    const canFloat = typeof panel.showPopover === 'function';
    const canShowSheet = typeof sheet.showModal === 'function';
    const triggers = new Map();
    const edge = 12;
    const gap = 12;
    let activeCard = null;
    let hoveredCard = null;
    let focusTrigger = null;
    let sheetTrigger = null;
    let sheetCard = null;
    let ignoreFocus = false;
    let openTimer;
    let closeTimer;
    let positionFrame;
    let backdropPress = false;

    function configureLinks(card, expanded = false, control = desktop.matches && canFloat ? panel : sheet) {
        for (const link of triggers.get(card)) {
            link.setAttribute('aria-controls', control.id);
            link.setAttribute('aria-expanded', String(expanded));
            if (control === sheet) link.setAttribute('aria-haspopup', 'dialog');
            else link.removeAttribute('aria-haspopup');
        }
    }

    function fill(surface, card) {
        const template = document.getElementById(card.dataset.moviePreview);
        const content = template.content.cloneNode(true);
        content.querySelector('[data-movie-preview-title]').id = surface.getAttribute('aria-labelledby');
        surface.querySelector('[data-movie-preview-content]').replaceChildren(content);
    }

    function restoreFocus(link) {
        if (!link?.isConnected || document.activeElement === link) return;
        ignoreFocus = true;
        link.focus({ preventScroll: true });
        ignoreFocus = false;
    }

    function closePanel(restore = false) {
        clearTimeout(openTimer);
        clearTimeout(closeTimer);
        if (!activeCard) return;

        const card = activeCard;
        const returnTo = focusTrigger ?? triggers.get(card)[0];
        const focusWasInPanel = panel.contains(document.activeElement);
        activeCard = null;
        focusTrigger = null;
        ignoreFocus = true;
        panel.hidePopover();
        ignoreFocus = false;
        panel.classList.remove('is-active');
        card.classList.remove('is-active');
        configureLinks(card);
        panel.querySelector('[data-movie-preview-content]').replaceChildren();
        if (restore && focusWasInPanel) restoreFocus(returnTo);
    }

    function positionPanel() {
        const anchor = activeCard.querySelector('.movie-card__media');
        const rect = anchor.getBoundingClientRect();
        const scrollRegion = anchor.closest('[data-scroll-region]')?.getBoundingClientRect();
        const rightEdge = document.documentElement.clientWidth - edge;
        const bottomEdge = window.innerHeight - edge;
        const header = document.querySelector('.site-header');
        const topEdge = Math.max(edge, (header?.getBoundingClientRect().bottom ?? 0) + edge);
        const left = Math.max(rect.left, scrollRegion?.left ?? edge, edge);
        const right = Math.min(rect.right, scrollRegion?.right ?? rightEdge, rightEdge);

        if (right <= left || rect.bottom <= topEdge || rect.top >= bottomEdge || bottomEdge - topEdge < 100) return false;

        const roomRight = rightEdge - right - gap;
        const roomLeft = left - edge - gap;
        const preferred = Math.min(352, rightEdge - edge);
        const opensRight = roomRight >= preferred || (roomLeft < preferred && roomRight >= roomLeft);
        const available = opensRight ? roomRight : roomLeft;
        const width = Math.min(preferred, Math.max(256, available));
        const idealLeft = opensRight ? right + gap : left - gap - width;
        const panelLeft = Math.max(edge, Math.min(idealLeft, rightEdge - width));

        panel.dataset.side = opensRight ? 'right' : 'left';
        panel.style.setProperty('--movie-panel-width', width + 'px');
        panel.style.setProperty('--movie-panel-max-height', (bottomEdge - topEdge) + 'px');
        const height = panel.offsetHeight;
        const panelTop = Math.max(topEdge, Math.min(rect.top - 4, bottomEdge - height));
        const caret = Math.max(22, Math.min(rect.top + rect.height / 2 - panelTop, height - 22));
        panel.style.setProperty('--movie-panel-left', panelLeft + 'px');
        panel.style.setProperty('--movie-panel-top', panelTop + 'px');
        panel.style.setProperty('--movie-panel-caret', caret + 'px');
        return true;
    }

    function openPanel(card, link = null) {
        clearTimeout(closeTimer);
        if (!desktop.matches || !canFloat || sheet.open) return;
        if (card === activeCard) {
            if (link) focusTrigger = link;
            return;
        }

        closePanel();
        const lastLink = triggers.get(card).at(-1);
        (lastLink.closest('h3') ?? lastLink).after(panel);
        fill(panel, card);
        activeCard = card;
        focusTrigger = link;
        card.classList.add('is-active');
        panel.showPopover();
        if (!positionPanel()) {
            closePanel();
            return;
        }
        panel.classList.add('is-active');
        configureLinks(card, true, panel);
    }

    function closeWhenIdle() {
        clearTimeout(closeTimer);
        closeTimer = setTimeout(() => {
            if (!activeCard || activeCard === hoveredCard || panel.matches(':hover')) return;
            const focused = document.activeElement;
            if (panel.contains(focused) || triggers.get(activeCard).includes(focused)) return;
            closePanel();
        }, 180);
    }

    function openSheet(card, link) {
        closePanel();
        fill(sheet, card);
        sheetCard = card;
        sheetTrigger = link;
        configureLinks(card, true, sheet);
        sheet.showModal();
    }

    for (const card of cards) {
        const links = [...card.querySelectorAll('[data-movie-preview-link]')];
        triggers.set(card, links);
        if ((desktop.matches && canFloat) || canShowSheet) configureLinks(card);

        const hoverTargets = card.hasAttribute('data-preview-media-only') ? links : [card];
        for (const target of hoverTargets) {
            target.addEventListener('pointerenter', event => {
                if (!desktop.matches || !canFloat || event.pointerType === 'touch') return;
                hoveredCard = card;
                clearTimeout(closeTimer);
                clearTimeout(openTimer);
                if (card !== activeCard && !panel.contains(document.activeElement)) {
                    openTimer = setTimeout(() => openPanel(card), 210);
                }
            });
            target.addEventListener('pointerleave', event => {
                if (event.pointerType === 'touch' || hoveredCard !== card) return;
                hoveredCard = null;
                clearTimeout(openTimer);
                if (card === activeCard) closeWhenIdle();
            });
        }

        card.addEventListener('focusin', event => {
            if (!ignoreFocus && !sheetCard && links.includes(event.target)) openPanel(card, event.target);
        });
        card.addEventListener('focusout', event => {
            if (card !== activeCard) return;
            const next = event.relatedTarget;
            const remainsInside = card.hasAttribute('data-preview-media-only')
                ? links.includes(next) || panel.contains(next)
                : card.contains(next);
            if (!remainsInside) closePanel();
        });
        card.addEventListener('click', event => {
            if (!canShowSheet || sheet.open || event.defaultPrevented || event.button !== 0
                || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || panel.contains(event.target)
                || (desktop.matches && canFloat && event.pointerType !== 'touch')) return;
            const link = event.target.closest('[data-movie-preview-link]');
            if (!link && (card.hasAttribute('data-preview-media-only') || event.target.closest('a, button'))) return;
            event.preventDefault();
            openSheet(card, link ?? links[0]);
        });
    }

    panel.addEventListener('pointerenter', () => {
        clearTimeout(openTimer);
        clearTimeout(closeTimer);
    });
    panel.addEventListener('pointerleave', closeWhenIdle);

    document.addEventListener('pointerdown', event => {
        if (activeCard && !activeCard.contains(event.target)) closePanel();
    });
    document.addEventListener('keydown', event => {
        if (event.key !== 'Escape' || sheet.open) return;
        if (activeCard) event.preventDefault();
        closePanel(true);
    });
    desktop.addEventListener('change', () => {
        closePanel(true);
        for (const card of cards) {
            if (card !== sheetCard) configureLinks(card);
        }
    });

    function queuePosition(event) {
        if (!activeCard || positionFrame || (event.target instanceof Node && panel.contains(event.target))) return;
        positionFrame = requestAnimationFrame(() => {
            positionFrame = null;
            if (activeCard && !positionPanel()) closePanel(true);
        });
    }
    window.addEventListener('resize', queuePosition);
    window.addEventListener('scroll', queuePosition, { capture: true, passive: true });

    sheet.querySelector('[data-movie-preview-close]').addEventListener('click', () => sheet.close());
    sheet.addEventListener('pointerdown', event => { backdropPress = event.target === sheet; });
    sheet.addEventListener('click', event => {
        if (backdropPress && event.target === sheet) sheet.close();
        backdropPress = false;
    });
    sheet.addEventListener('close', () => {
        configureLinks(sheetCard);
        restoreFocus(sheetTrigger);
        sheet.querySelector('[data-movie-preview-content]').replaceChildren();
        sheetCard = null;
        sheetTrigger = null;
    });
})();
