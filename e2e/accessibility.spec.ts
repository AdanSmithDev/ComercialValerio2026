import AxeBuilder from '@axe-core/playwright';
import { expect, test, type Page } from '@playwright/test';

async function signIn(page: Page): Promise<void> {
    await page.goto('/login');
    await page.getByLabel('Usuario').fill('e2e-admin');
    await page.getByLabel('Contraseña').fill('password');
    await page.getByRole('button', { name: 'Entrar' }).click();
    await expect(page).toHaveURL(/\/dashboard$/);
}

for (const screen of ['login', 'dashboard', 'customers', 'products', 'inventory', 'sales', 'sales/create', 'orders', 'orders/create', 'admin/categories/create', 'admin/reports/daily'] as const) {
    test(`RNF-004 axe revisa ${screen}`, async ({ page }, testInfo) => {
        for (const colorScheme of ['light', 'dark'] as const) {
            await page.emulateMedia({ colorScheme, reducedMotion: 'reduce' });
            if (screen !== 'login' && colorScheme === 'light') {
                await signIn(page);
            }
            if (screen !== 'dashboard' || colorScheme === 'dark') {
                await page.goto(`/${screen}`);
            }
            await page.waitForFunction(theme => document.documentElement.dataset.bsTheme === theme, colorScheme);
            if (screen === 'sales/create') {
                await expect(page.getByRole('heading', { name: 'Venta en curso' })).toBeVisible();
                await page.getByRole('button', { name: /Seleccionar cliente/ }).click();
                await expect(page.getByRole('combobox', { name: 'Nombre, DNI o teléfono' })).toBeFocused();
            }

            const results = await new AxeBuilder({ page })
                .withTags(['wcag2a', 'wcag2aa', 'wcag21aa', 'wcag22aa'])
                .analyze();
            await testInfo.attach(`axe-${screen}-${colorScheme}.json`, {
                body: JSON.stringify(results.violations, null, 2),
                contentType: 'application/json',
            });
            expect.soft(results.violations.map(({ id, impact, nodes }) => ({
                id, impact, targets: nodes.map(node => node.target),
            })), colorScheme).toEqual([]);
        }
    });
}
