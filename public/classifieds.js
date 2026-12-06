for (const board of document.querySelectorAll('[data-classifieds-board]')) {
    const form = board.querySelector('[data-classifieds-filters]');
    const results = board.querySelector('[data-classifieds-results]');
    const search = form?.querySelector('[name="classifiedsSearch"]');
    if (!form || !results || !search) continue;

    const title = results.querySelector('[data-classifieds-results-title]');
    const status = results.querySelector('[data-classifieds-status]');
    const content = results.querySelector('[data-classifieds-content]');
    const subjectFilter = form.querySelector('[data-classifieds-subject-filter]');
    const subject = subjectFilter?.querySelector('select');
    const fields = ['classifiedsSearch', 'classifiedsPeriod', 'classifiedsSort'];
    let pending;
    let timer;

    function filterUrl() {
        const url = new URL(form.action);
        for (const [key, value] of new FormData(form)) {
            if (value) url.searchParams.set(key, value);
            else url.searchParams.delete(key);
        }
        url.searchParams.delete('classifiedsPage');
        return url;
    }

    function syncFields(url) {
        for (const field of fields) form.elements.namedItem(field).value = url.searchParams.get(field) ?? '';
        if (subject) subject.value = url.searchParams.get('classifiedsSubject') ?? '';
        if ('newest' === form.elements.classifiedsSort.value || form.elements.classifiedsSort.selectedIndex < 0) {
            form.elements.classifiedsSort.value = '';
        }
    }

    async function refresh(url, historyMethod, focusResults = false) {
        clearTimeout(timer);
        pending?.abort();
        pending = new AbortController();
        const { signal } = pending;
        results.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(url, { signal });
            if (!response.ok || response.redirected) throw new Error('Listings unavailable');
            const html = new DOMParser().parseFromString(await response.text(), 'text/html');
            const replacement = html.querySelector('[data-classifieds-content]');
            const newTitle = html.querySelector('[data-classifieds-results-title]');
            const newStatus = html.querySelector('[data-classifieds-status]');
            if (!replacement || !newTitle || !newStatus) throw new Error('Listings unavailable');
            if (historyMethod && String(url) !== location.href) history[historyMethod]({ classifieds: true }, '', url);
            title.textContent = newTitle.textContent;
            status.textContent = newStatus.textContent;
            content.replaceChildren(...replacement.childNodes);
            const newSubjectFilter = html.querySelector('[data-classifieds-subject-filter]');
            if (subject && newSubjectFilter) {
                subject.replaceChildren(...newSubjectFilter.querySelector('select').children);
                subjectFilter.hidden = newSubjectFilter.hidden;
            }
            if (focusResults) {
                title.tabIndex = -1;
                title.focus();
            }
        } catch {
            if (!signal.aborted) location.assign(url);
        } finally {
            if (!signal.aborted) results.removeAttribute('aria-busy');
        }
    }

    form.classList.add('classifieds-enhanced');
    form.addEventListener('submit', (event) => {
        event.preventDefault();
        refresh(filterUrl(), 'pushState');
    });
    search.addEventListener('input', () => {
        clearTimeout(timer);
        pending?.abort();
        timer = setTimeout(() => refresh(filterUrl(), 'replaceState'), 220);
    });
    form.addEventListener('change', (event) => {
        if (['classifiedsSubject', 'classifiedsPeriod', 'classifiedsSort'].includes(event.target.name))
            refresh(filterUrl(), 'pushState');
    });
    results.addEventListener('click', (event) => {
        const link = event.target.closest('a[data-classifieds-refine]');
        if (
            !link ||
            event.defaultPrevented ||
            event.button !== 0 ||
            event.metaKey ||
            event.ctrlKey ||
            event.shiftKey ||
            event.altKey ||
            link.target
        )
            return;
        event.preventDefault();
        const url = new URL(link.href);
        syncFields(url);
        refresh(url, 'pushState', true);
    });
    window.addEventListener('popstate', () => {
        const url = new URL(location.href);
        if (url.pathname !== new URL(form.action).pathname) return;
        syncFields(url);
        refresh(url);
    });
}
