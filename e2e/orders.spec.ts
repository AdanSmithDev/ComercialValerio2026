import AxeBuilder from '@axe-core/playwright';
import { expect, test } from '@playwright/test';

test('RF-034 RF-035 RF-036 registra, edita y cobra un pedido desde el navegador', async ({ page }) => {
    test.setTimeout(60_000);
    await page.goto('/login');
    await page.getByLabel('Usuario').fill('e2e-employee');
    await page.getByLabel('Contraseña').fill('password');
    await page.getByRole('button', { name: 'Entrar' }).click();
    await expect(page).toHaveURL(/\/dashboard$/);

    await page.goto('/orders/create');
    await page.getByLabel('Cliente', { exact: true }).selectOption({ label: 'Rosa [Prueba] Mendoza · Pasaje Las Flores 120 (prueba)' });
    await page.getByLabel('Producto', { exact: true }).selectOption({ label: '[Prueba] Agua de 20 L' });
    await expect(page.getByText('Stock disponible')).toBeVisible();
    await page.getByLabel('Cantidad', { exact: true }).fill('2');
    await expect(page.getByText('Total estimado').locator('..')).toContainText('30.00');
    await page.getByRole('button', { name: 'Registrar pedido' }).click();
    await expect(page.getByRole('heading', { name: /Pedido #\d+/ })).toBeVisible();
    await expect(page.getByText('A domicilio · En proceso')).toBeVisible();

    await page.getByRole('link', { name: 'Editar pedido' }).click();
    await page.getByLabel('Cantidad', { exact: true }).fill('1');
    await page.getByRole('button', { name: 'Guardar cambios' }).click();
    await expect(page.getByRole('link', { name: 'PDF de la versión 2' })).toBeVisible();
    await page.getByText('Registrar entrega y pago', { exact: true }).click();
    await page.getByLabel('Efectivo', { exact: true }).fill('15.00');
    await page.getByRole('button', { name: 'Confirmar entrega' }).click();
    await expect(page.getByText('A domicilio · Entregado')).toBeVisible();
    await expect(page.getByRole('link', { name: 'Comprobante PDF' })).toBeVisible();

    await page.getByRole('link', { name: 'Enviar por WhatsApp' }).click();
    await expect(page.getByRole('heading', { name: 'Enviar comprobante por WhatsApp' })).toBeVisible();
    await expect(page.getByText(/Modo simulado/)).toBeVisible();
    await page.getByLabel('Teléfono del cliente').fill('999555888');
    await page.getByRole('checkbox', { name: /El cliente autorizó recibir/ }).check();
    await page.getByRole('button', { name: 'Confirmar envío' }).click();
    await expect(page.getByRole('table', { name: 'Solicitudes recientes' })).toContainText('En cola');
    const a11y = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21aa', 'wcag22aa']).analyze();
    expect(a11y.violations.map(violation => violation.id)).toEqual([]);

    await page.goto('/dashboard?days=30');
    await expect(page.locator('[data-activity-chart] .apexcharts-canvas')).toBeVisible();
    await expect(page.locator('[data-stock-chart] .apexcharts-canvas')).toBeVisible();
    await page.getByText('Ver datos por fecha').click();
    await expect(page.getByRole('table', { name: 'Actividad comercial por fecha' })).toBeVisible();
});
