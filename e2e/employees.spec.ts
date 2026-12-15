import { randomInt } from 'node:crypto';
import { expect, test } from '@playwright/test';

test('RF-006 a RF-009 administran empleados desde Metis', async ({ page }, testInfo) => {
    test.setTimeout(90_000);
    if (testInfo.project.name === 'tablet') {
        await page.setViewportSize({ width: 390, height: 844 });
    }

    const dni = String(randomInt(80_000_000, 90_000_000));
    const name = 'Ana Pruebas';
    const renamed = 'Ana Editada';
    const username = 'ana.' + dni;
    const password = 'N7!vr8#Zq2';

    await page.goto('/login');
    await page.getByLabel('Usuario').fill('e2e-admin');
    await page.getByLabel('Contraseña').fill('password');
    await page.getByRole('button', { name: 'Entrar' }).click();
    await expect(page).toHaveURL(/\/dashboard$/);

    await page.goto('/admin/employees');
    await page.getByRole('link', { name: 'Nuevo empleado' }).click();
    await page.getByLabel('Nombres', { exact: true }).fill(name);
    await page.getByLabel('Apellidos').fill(dni);
    await page.getByLabel('DNI').fill(dni);
    await page.getByLabel('Teléfono').fill('+51 912-345-678');
    await expect(page.locator('input[name=username]')).toHaveCount(0);
    await page.getByLabel('Contraseña', { exact: true }).fill(password);
    await page.getByLabel('Confirmar contraseña').fill(password);
    await page.getByRole('button', { name: 'Guardar empleado' }).click();
    const issued = page.getByRole('status', { name: 'Credenciales emitidas' });
    await expect(issued).toBeVisible();
    await expect(issued.locator('code')).toHaveText([username, password]);
    await page.reload();
    await expect(issued).toHaveCount(0);

    await page.getByRole('link', { name: `Editar ${name} ${dni}` }).click();
    await page.getByLabel('Nombres', { exact: true }).fill(renamed);
    await page.getByRole('button', { name: 'Guardar empleado' }).click();
    const row = page.getByRole('row').filter({ hasText: `${renamed} ${dni}` });
    await expect(row).toContainText('51912345678');

    await row.getByRole('link', { name: 'Credenciales', exact: false }).click();
    const newPassword = 'Q7!f9#Lm2x';
    await expect(page.getByText(username, { exact: true })).toBeVisible();
    await page.getByLabel('Nueva contraseña', { exact: true }).fill(newPassword);
    await page.getByLabel('Confirmar contraseña').fill(newPassword);
    await page.getByRole('button', { name: 'Guardar credenciales' }).click();
    await expect(issued.locator('code')).toHaveText([username, newPassword]);

    await row.getByRole('link', { name: 'Desactivar', exact: false }).click();
    await page.getByRole('button', { name: 'Desactivar empleado' }).click();
    await expect(row).toContainText('Inactivo');
    await row.getByRole('link', { name: 'Reactivar', exact: false }).click();
    await page.getByRole('button', { name: 'Reactivar empleado' }).click();
    await expect(row).toContainText('Activo');
    expect(await page.evaluate(() => document.documentElement.scrollWidth > innerWidth)).toBe(false);
});
