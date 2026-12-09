const movementForm = document.querySelector('[data-stock-form]');
const equivalent = movementForm?.querySelector('[data-stock-equivalent]');

if (equivalent) {
    const variant = movementForm.querySelector('[name="variant_id"]');
    const quantity = movementForm.querySelector('[name="quantity"]');
    const updateEquivalent = () => {
        const base = variant.selectedOptions[0]?.dataset.baseQuantity;
        const units = quantity.value;
        if (!base || !/^[0-9]+$/.test(units) || BigInt(units) === 0n || !quantity.validity.valid) {
            equivalent.textContent = '';
            return;
        }
        const [whole, decimals = ''] = base.split('.');
        const fixedScale = BigInt(whole + decimals.padEnd(4, '0')) * BigInt(units);
        const precision = (fixedScale % 10000n).toString().padStart(4, '0').replace(/0+$/, '');
        const value = (fixedScale / 10000n).toString() + (precision ? ',' + precision : '');
        equivalent.textContent = 'Equivale a ' + value + ' ' + movementForm.dataset.unit + '.';
    };
    variant.addEventListener('change', updateEquivalent);
    quantity.addEventListener('input', updateEquivalent);
    updateEquivalent();
}
