'use strict';

document.querySelectorAll('[data-record-filter]').forEach(filter => {
    const list = document.getElementById(filter.dataset.recordFilter);
    const search = filter.querySelector('[data-record-search]');
    const status = filter.querySelector('[data-record-status]');
    const count = filter.querySelector('[data-record-count]');
    const previous = filter.querySelector('[data-record-prev]');
    const next = filter.querySelector('[data-record-next]');
    const pageSize = 12;
    const normalize = text => text.trim().toLocaleLowerCase('vi').normalize('NFC');
    const records = [...list.children].map(row => ({ row, text: normalize(row.textContent) }));
    let page = 1;

    function display() {
        const term = normalize(search.value);
        const matching = records.filter(({ row, text }) => text.includes(term) && (!status?.value || row.dataset.status === status.value));
        const visible = new Set(matching.slice((page - 1) * pageSize, page * pageSize));
        records.forEach(record => { record.row.hidden = !visible.has(record); });
        const pages = Math.ceil(matching.length / pageSize);
        count.textContent = pages ? page + ' / ' + pages + ' · ' + matching.length + ' mục' : 'Không có mục phù hợp';
        previous.disabled = page <= 1;
        next.disabled = page >= pages;
    }

    function reset() {
        page = 1;
        display();
    }

    search.addEventListener('input', reset);
    status?.addEventListener('change', reset);
    previous.addEventListener('click', () => { page--; display(); });
    next.addEventListener('click', () => { page++; display(); });
    filter.hidden = false;
    display();
});
