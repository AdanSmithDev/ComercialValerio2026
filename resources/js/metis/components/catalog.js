const catalog = document.querySelector('[data-live-catalog]');
const filters = catalog?.querySelector('form');

if (filters) {
    let timer;
    let pending;
    const currentParts = () => [...catalog.querySelectorAll('.card-body, .card-footer')];

    async function loadResults() {
        const url = new URL(filters.action);
        const values = new FormData(filters);
        for (const [name, value] of values) {
            if (value) url.searchParams.set(name, value);
        }

        pending?.abort();
        const controller = new AbortController();
        pending = controller;
        catalog.setAttribute('aria-busy', 'true');

        try {
            const response = await fetch(url, { signal: controller.signal });
            if (!response.ok || response.redirected) {
                window.location.assign(url);
                return;
            }
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            const parts = [...page.querySelectorAll('[data-live-catalog] .card-body, [data-live-catalog] .card-footer')];
            if (parts.length !== 2) return;
            currentParts().forEach((part, index) => part.replaceWith(parts[index]));
            window.history.replaceState(null, '', url);
        } catch (error) {
            if (error.name !== 'AbortError') {
                window.location.assign(url);
            }
        } finally {
            if (pending === controller) {
                catalog.removeAttribute('aria-busy');
            }
        }
    }

    filters.querySelector('[name="q"]').addEventListener('input', () => {
        window.clearTimeout(timer);
        timer = window.setTimeout(loadResults, 300);
    });
    for (const select of filters.querySelectorAll('select')) {
        select.addEventListener('change', () => {
            window.clearTimeout(timer);
            loadResults();
        });
    }
    filters.addEventListener('submit', event => {
        event.preventDefault();
        window.clearTimeout(timer);
        loadResults();
    });
}

const productForm = document.querySelector('[data-product-form]');
for (const toggle of productForm?.querySelectorAll('[data-product-toggle]') ?? []) {
    const section = productForm.querySelector('[data-product-fields="' + toggle.dataset.productToggle + '"]');
    const sync = () => {
        section.hidden = !toggle.checked;
        for (const field of section.querySelectorAll('input, select')) {
            field.disabled = !toggle.checked;
            field.required = toggle.checked;
        }
    };
    toggle.addEventListener('change', sync);
    sync();
}

for (const group of productForm?.querySelectorAll('[data-variants]') ?? []) {
    const rows = group.querySelector('[data-variant-rows]');
    const template = group.querySelector('template');
    const add = group.querySelector('[data-add-variant]');
    let index = rows.children.length;

    const updateControls = () => {
        add.disabled = rows.children.length >= 50;
        for (const button of rows.querySelectorAll('[data-remove-variant]')) {
            button.hidden = false;
            button.disabled = rows.children.length <= 1;
        }
    };

    add.hidden = false;
    add.addEventListener('click', () => {
        const fragment = template.content.cloneNode(true);
        for (const element of fragment.querySelectorAll('[id], [name], [for]')) {
            for (const attribute of ['id', 'name', 'for']) {
                if (element.hasAttribute(attribute)) {
                    element.setAttribute(attribute, element.getAttribute(attribute).replace('__index__', index));
                }
            }
        }
        rows.append(fragment);
        index++;
        updateControls();
        rows.lastElementChild.querySelector('input')?.focus();
    });

    rows.addEventListener('click', event => {
        const button = event.target.closest('[data-remove-variant]');
        if (!button || rows.children.length <= 1) return;
        button.closest('[data-variant-row]').remove();
        updateControls();
        add.focus();
    });

    updateControls();
}
