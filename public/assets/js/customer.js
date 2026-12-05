'use strict';

for (const menu of document.querySelectorAll('[data-customer-menu]')) {
    const trigger = menu.querySelector('summary');
    menu.addEventListener('keydown', event => {
        if (event.key === 'Escape' && menu.open) {
            event.preventDefault();
            menu.open = false;
            trigger.focus();
        }
    });
    document.addEventListener('click', event => {
        if (!menu.contains(event.target)) menu.open = false;
    });
}

const printTickets = document.querySelector('[data-print-tickets]');
if (printTickets) {
    printTickets.hidden = false;
    printTickets.addEventListener('click', () => window.print());
}
