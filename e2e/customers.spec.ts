import { randomInt } from 'node:crypto';
import { expect, test } from '@playwright/test';

test('RF-010..013 registra, busca, edita y cambia estado de un cliente', async ({ page }) => {
    test.setTimeout(90_000);
    const dni = String(randomInt(10_000_000, 100_000_000));

    await page.goto('/login');
    await page.getByLabel('Usuario').fill('e2e-employee');
    await page.getByLabel('Contraseña').fill('password');
    await page.getByRole('button', { name: 'Entrar' }).click();
    await expect(page).toHaveURL(/\/dashboard$/);
    await page.goto('/customers');
    await page.getByRole('link', { name: 'Nuevo cliente' }).click();
    await page.getByLabel('Nombres').fill('Lucía');
    await page.getByLabel('Apellidos').fill('Valerio');
    await page.getByLabel('DNI').fill(dni);
    await page.getByLabel('Teléfono (opcional)').fill('300 123 4567');
    await page.getByLabel('Dirección').fill('Calle 10');
    await page.getByRole('button', { name: 'Guardar cliente' }).click();
    await expect(page).toHaveURL(/\/customers$/);
    await expect(page.getByRole('table')).toContainText(dni);

    const search = page.getByLabel('Buscar por nombre, teléfono o DNI');
    const queries: string[] = [];
    page.on('request', request => {
        const url = new URL(request.url());
        if (url.pathname === '/customers' && request.resourceType() === 'fetch' && url.searchParams.has('q')) {
            queries.push(url.searchParams.get('q')!);
        }
    });
    await search.focus();
    await search.evaluate((field: HTMLInputElement, value) => {
        for (const text of [value.slice(0, 4), value]) {
            field.value = text;
            field.dispatchEvent(new Event('input', { bubbles: true }));
        }
    }, dni);
    await expect(page).toHaveURL(url => url.searchParams.get('q') === dni);
    expect(queries).toEqual([dni]);
    await expect(search).toBeFocused();
    const row = page.getByRole('row', { name: new RegExp(dni) });
    await expect(row).toContainText('Lucía Valerio');
    await expect(row).toContainText('3001234567');
    await row.getByRole('link', { name: 'Editar' }).click();
    await page.getByLabel('Dirección').fill('Calle 20');
    await page.getByRole('button', { name: 'Guardar cliente' }).click();
    await expect(page.getByRole('row', { name: new RegExp(dni) })).toContainText('Calle 20');

    await page.getByRole('row', { name: new RegExp(dni) }).getByRole('link', { name: 'Desactivar' }).click();
    await expect(page.getByText('Su información y su historial se conservarán.')).toBeVisible();
    await page.getByRole('button', { name: 'Confirmar desactivación' }).click();
    await expect(page.getByRole('row', { name: new RegExp(dni) })).toContainText('Inactivo');
    await page.getByRole('row', { name: new RegExp(dni) }).getByRole('link', { name: 'Reactivar' }).click();
    await page.getByRole('button', { name: 'Confirmar reactivación' }).click();
    await expect(page.getByRole('row', { name: new RegExp(dni) })).toContainText('Activo');

    await page.goto('/customers/create');
    await page.getByLabel('Nombres').fill('Otra');
    await page.getByLabel('Apellidos').fill('Persona');
    await page.getByLabel('DNI').fill(dni);
    await page.getByLabel('Dirección').fill('Calle 30');
    await page.getByRole('button', { name: 'Guardar cliente' }).click();
    await expect(page.getByText('Revise los campos marcados antes de guardar.')).toBeVisible();
    await expect(page.getByLabel('DNI')).toBeFocused();
});
