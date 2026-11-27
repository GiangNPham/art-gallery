const searchForm = document.querySelector('form[data-live-search]');
if (searchForm) {
    const input = searchForm.elements.q;
    let timer;
    let controller;
    let version = 0;
    const invalidate = () => {
        clearTimeout(timer);
        controller?.abort();
        version += 1;
    };
    const search = async () => {
        const current = version;
        const url = new URL(searchForm.action);
        url.search = new URLSearchParams(new FormData(searchForm)).toString();
        controller = new AbortController();
        const results = document.getElementById('list-results');
        results.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(url, {signal: controller.signal});
            if (!response.ok) throw new Error('Search failed');
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            const updated = page.getElementById('list-results');
            if (!updated) throw new Error('Search unavailable');
            if (current !== version) return;
            results.replaceWith(updated);
            history.replaceState(null, '', url);
        } catch (error) {
            if (error.name !== 'AbortError' && current === version) window.location.assign(url);
        } finally {
            if (current === version) document.getElementById('list-results').removeAttribute('aria-busy');
        }
    };
    input.addEventListener('input', (event) => {
        invalidate();
        if (!event.isComposing) timer = setTimeout(search, 300);
    });
    input.addEventListener('compositionend', () => {
        invalidate();
        timer = setTimeout(search, 300);
    });
    searchForm.addEventListener('submit', (event) => {
        event.preventDefault();
        invalidate();
        search();
    });
    searchForm.querySelectorAll('select').forEach(select => select.addEventListener('change', () => {
        invalidate();
        search();
    }));
}
