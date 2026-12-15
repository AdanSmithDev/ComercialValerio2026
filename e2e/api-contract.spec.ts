import { expect, test } from '@playwright/test';

test('RNF-006 consume las tres operaciones REST con el motor del navegador', async ({ page }) => {
    await page.goto('/login');

    const result = await page.evaluate(async () => {
        const headers = {
            Accept: 'application/json',
            Authorization: 'Bearer valerio-e2e-isolated-api-token',
        };
        const list = await fetch('/api/v1/products?q=azúcar+rubia&per_page=1', { headers });
        const product = (await list.json()).data[0];
        const detail = await fetch('/api/v1/products/' + product.id, { headers });
        const writeHeaders = {
            ...headers,
            'Content-Type': 'application/json',
            'Idempotency-Key': crypto.randomUUID(),
        };
        const saleInput = JSON.stringify({
            lines: [{ product_id: product.id, quantity: 1 }],
            payments: [{ code: 'Cash', amount: product.standard_price }],
        });
        const create = await fetch('/api/v1/sales', { method: 'POST', headers: writeHeaders, body: saleInput });
        const replay = await fetch('/api/v1/sales', { method: 'POST', headers: writeHeaders, body: saleInput });

        return {
            statuses: [list.status, detail.status, create.status, replay.status],
            productId: product.id,
            detail: (await detail.json()).data,
            sale: (await create.json()).data,
            replay: (await replay.json()).data,
        };
    });

    expect(result.statuses).toEqual([200, 200, 201, 200]);
    expect(result.detail).toMatchObject({ id: result.productId, sizes: [], presentations: [] });
    expect(result.sale).toMatchObject({ id: expect.any(Number), currency: 'PEN', total: result.detail.standard_price });
    expect(result.replay).toEqual(result.sale);
});
