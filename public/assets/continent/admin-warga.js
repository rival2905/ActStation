(() => {
    const table = document.getElementById('continent-warga');
    const filters = table?.querySelector('[data-table-filters]');
    if (!filters) return;

    const search = table.querySelector('#continent-search');
    const platform = table.querySelector('#continent-platform');
    const empty = table.querySelector('[data-table-empty]');
    const count = table.querySelector('[data-table-count]');
    const pages = table.querySelector('[data-table-pages]');
    const previous = table.querySelector('[data-table-prev]');
    const next = table.querySelector('[data-table-next]');
    const normalize = (text) => text.normalize('NFD').replace(/\p{M}/gu, '').trim().toLowerCase();
    // ponytail: filter the bounded private snapshot in-place. No query strings or extra API reads.
    const rows = [...table.querySelectorAll('[data-warga-platform]')].map((row) => ({
        row,
        values: [...row.querySelectorAll('[data-warga-search]')].map((cell) => normalize(cell.textContent)),
    }));
    const format = new Intl.NumberFormat('id-ID');
    const size = 10;
    let page = 0;

    function render() {
        const term = normalize(search.value);
        const start = page * size;
        let matches = 0;
        for (const { row, values } of rows) {
            const match = (!platform.value || row.dataset.wargaPlatform === platform.value)
                && (!term || values.some((value) => value.includes(term)));
            row.hidden = !match || matches < start || matches >= start + size;
            if (match) matches++;
        }
        empty.hidden = matches !== 0;
        pages.hidden = rows.length <= size;
        previous.setAttribute('aria-disabled', String(page === 0));
        next.setAttribute('aria-disabled', String(start + size >= matches));
        const range = matches ? `${format.format(start + 1)}–${format.format(Math.min(start + size, matches))} dari ` : '';
        count.textContent = `${range}${format.format(matches)} hasil · ${format.format(rows.length)} username diimpor`;
    }

    function firstPage() {
        page = 0;
        render();
    }

    search.addEventListener('input', firstPage);
    platform.addEventListener('change', firstPage);
    table.querySelector('[data-table-reset]').addEventListener('click', () => {
        search.value = '';
        platform.value = '';
        firstPage();
        search.focus();
    });
    for (const [button, step] of [[previous, -1], [next, 1]]) {
        button.addEventListener('click', () => {
            if (button.getAttribute('aria-disabled') === 'true') return;
            page += step;
            render();
        });
    }
    filters.hidden = false;
    render();
})();
