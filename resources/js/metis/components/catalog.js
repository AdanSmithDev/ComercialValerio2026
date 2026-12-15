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
