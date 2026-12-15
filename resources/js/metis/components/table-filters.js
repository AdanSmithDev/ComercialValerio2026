export const tableSearchDelay = 300;

const textFields = 'input[type="search"], input[type="text"], input[type="number"]';
const filterFields = 'input:not([type="hidden"]), select';
const parts = '[data-table-filter-part]';

function initialValue(field) {
    if (field instanceof HTMLSelectElement) {
        return ([...field.options].find(option => option.defaultSelected) ?? field.options[0])?.value ?? '';
    }
    return field.defaultValue;
}

export function mountTableFilters(form) {
    const scope = form.closest('[data-table-filter-scope]');
    const error = form.querySelector('[data-table-filter-error]');
    const status = form.querySelector('[data-table-filter-status]');
    const endpoint = new URL(form.action);
    let timer;
    let pending;

    function showError(message = '') {
        error.querySelector('[role="alert"]').textContent = message;
        error.hidden = !message;
    }

    function cancelPending() {
        window.clearTimeout(timer);
        pending?.abort();
    }

    function formUrl() {
        const url = new URL(endpoint);
        for (const [name, value] of new FormData(form)) {
            if (value.trim() !== '') url.searchParams.append(name, value.trim());
        }
        return url;
    }

    async function loadResults(url, { navigation = 'replace', syncFields = false } = {}) {
        cancelPending();
        showError();
        status.textContent = '';

        const request = new AbortController();
        pending = request;
        const currentParts = [...scope.querySelectorAll(parts)];
        currentParts.forEach(part => part.setAttribute('aria-busy', 'true'));

        try {
            const response = await fetch(url, {
                headers: { Accept: 'application/json, text/html' },
                signal: request.signal,
            });
            if (response.status === 422) {
                const { message, errors } = await response.json();
                if (!request.signal.aborted) showError(Object.values(errors ?? {}).flat()[0] ?? message);
                return;
            }
            if (!response.ok || response.redirected) throw new Error('Respuesta de filtros no disponible.');

            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            if (request.signal.aborted) return;
            const nextForm = page.querySelector('[data-table-filters]');
            const nextScope = nextForm?.closest('[data-table-filter-scope]');
            const nextParts = [...(nextScope?.querySelectorAll(parts) ?? [])];
            const replacements = currentParts.map(part => nextParts.find(next => next.dataset.tableFilterPart === part.dataset.tableFilterPart));
            if (replacements.some(part => !part)) throw new Error('Resultados de filtros incompletos.');

            const restoreFocus = currentParts.some(part => part.contains(document.activeElement));
            currentParts.forEach((part, index) => part.replaceChildren(...replacements[index].childNodes));

            if (syncFields) {
                for (const field of form.querySelectorAll(filterFields)) {
                    field.value = nextForm.elements.namedItem(field.name).value;
                }
            }
            if (navigation === 'push') window.history.pushState(null, '', url);
            if (navigation === 'replace') window.history.replaceState(window.history.state, '', url);

            if (restoreFocus) {
                const target = scope.querySelector('[data-table-filter-focus]') ?? form.querySelector(filterFields);
                target?.focus({ preventScroll: true });
            }
            status.textContent = scope.querySelector('[data-table-filter-count]')?.textContent.trim() || 'Resultados actualizados.';
        } catch {
            if (!request.signal.aborted) {
                showError('No se pudieron actualizar los resultados. Vuelve a intentarlo.');
            }
        } finally {
            if (pending === request) {
                currentParts.forEach(part => part.removeAttribute('aria-busy'));
                pending = undefined;
            }
        }
    }

    function applyFilters() {
        if (!form.checkValidity()) {
            showError(form.querySelector(':invalid')?.validationMessage);
            return;
        }
        loadResults(formUrl());
    }

    function scheduleSearch(event) {
        if ((!event.target.matches(textFields) && event.target.type !== 'text') || event.isComposing) return;
        cancelPending();
        timer = window.setTimeout(applyFilters, tableSearchDelay);
    }

    form.addEventListener('input', scheduleSearch);
    form.addEventListener('compositionend', scheduleSearch);
    form.addEventListener('change', event => {
        if (event.target.matches(filterFields) && !event.target.matches(textFields)) {
            cancelPending();
            applyFilters();
        }
    });
    form.addEventListener('submit', event => {
        event.preventDefault();
        cancelPending();
        applyFilters();
    });
    scope.addEventListener('click', event => {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

        const clear = event.target.closest('[data-table-filter-clear]');
        if (clear) {
            event.preventDefault();
            for (const field of form.querySelectorAll(filterFields)) field.value = '';
            loadResults(endpoint, { syncFields: true });
            return;
        }

        const pageLink = event.target.closest('[data-table-pagination] a');
        if (pageLink) {
            event.preventDefault();
            const url = new URL(pageLink.href);
            if (!form.checkValidity()) {
                cancelPending();
                showError(form.querySelector(':invalid')?.validationMessage);
                return;
            }
            const filtered = formUrl();
            url.searchParams.delete('page');
            url.searchParams.sort();
            filtered.searchParams.sort();
            if (url.search !== filtered.search) {
                applyFilters();
                return;
            }
            loadResults(new URL(pageLink.href), { navigation: 'push' });
        }
    });
    window.addEventListener('popstate', () => {
        const url = new URL(window.location.href);
        if (url.pathname === endpoint.pathname) loadResults(url, { navigation: 'none', syncFields: true });
    });

    // The form can receive input while Vite loads the application bundle.
    if ([...form.querySelectorAll(filterFields)].some(field => field.value !== initialValue(field))) {
        timer = window.setTimeout(applyFilters, tableSearchDelay);
    }
}
