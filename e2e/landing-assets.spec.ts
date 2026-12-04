import { test, expect, type Page, type BrowserContext } from '@playwright/test';
import fs from 'node:fs';
import path from 'node:path';

// Gera as imagens da landing a partir das telas reais do app com o seed de demonstração.
// Saída: public/landing/*.webp (WebP real, convertido pelo próprio Chromium).
// Só roda sob demanda, porque sobrescreve os arquivos versionados e registra vendas no usuário de demonstração:
//   LANDING_ASSETS=1 npx playwright test e2e/landing-assets.spec.ts
const out = process.env.LANDING_OUT ?? path.join(process.cwd(), 'public', 'landing');

test.skip(!process.env.LANDING_ASSETS, 'Gerador de capturas: defina LANDING_ASSETS=1 para rodar');

type Crop = { x: number; y: number; w: number; h: number };

async function toWebp(ctx: BrowserContext, png: Buffer, name: string, crop?: Crop) {
    const helper = await ctx.newPage();
    const dataUrl = await helper.evaluate(async ({ b64, crop }: { b64: string; crop?: Crop }) => {
        const img = new Image();
        img.src = 'data:image/png;base64,' + b64;
        await img.decode();
        const c = document.createElement('canvas');
        const r = crop ?? { x: 0, y: 0, w: img.naturalWidth, h: img.naturalHeight };
        c.width = r.w;
        c.height = r.h;
        c.getContext('2d')!.drawImage(img, r.x, r.y, r.w, r.h, 0, 0, r.w, r.h);
        return c.toDataURL('image/webp', 0.86);
    }, { b64: png.toString('base64'), crop });
    await helper.close();
    const buf = Buffer.from(dataUrl.split(',')[1], 'base64');
    fs.writeFileSync(path.join(out, `${name}.webp`), buf);
}

async function login(page: Page) {
    await page.goto('/entrar');
    await page.fill('#email', 'dono@exemplo.test');
    await page.fill('#password', 'SenhaForte123!');
    await page.click('button[type="submit"]');
    await expect(page).toHaveURL(/\/pdv/);
}

test.use({ viewport: { width: 1280, height: 800 }, deviceScaleFactor: 1.25 });

test('gera as capturas reais da landing', async ({ page, context }) => {
    fs.mkdirSync(out, { recursive: true });
    await login(page);

    // 1. PDV desktop com sacola
    await page.click('button:has-text("Cappuccino cremoso")');
    await page.click('button:has-text("Pão de queijo mineiro")');
    await page.click('button:has-text("Pão de queijo mineiro")');
    await page.click('button:has-text("Café coado")');
    await page.waitForTimeout(300);
    await toWebp(context, await page.screenshot({ animations: 'disabled' }), 'pdv-desktop');

    // 2. Modal de cobrança: Pix + dinheiro na mesma venda
    await page.getByTestId('pos-cart').locator('button:has-text("Cobrar")').click();
    const tender = page.getByTestId('tender-modal');
    await expect(tender).toBeVisible();
    await tender.locator('input[placeholder="Valor parcial ou recebido"]').fill('20,00');
    await tender.locator('button:has-text("+ Somar")').click();
    await tender.locator('button:has-text("Dinheiro")').click();
    await tender.locator('input[placeholder="Valor parcial ou recebido"]').fill('20,00');
    await tender.locator('button:has-text("+ Somar")').click();
    await page.waitForTimeout(300);
    await toWebp(context, await tender.screenshot({ animations: 'disabled' }), 'cobranca');

    // 3. QR Pix
    await tender.locator('button:has-text("Pix")').first().click();
    await tender.locator('button:has-text("Mostrar QR Pix")').click();
    const qr = page.locator('h2:has-text("Cobrança Pix")').locator('..');
    await expect(qr.locator('svg')).toBeVisible();
    await page.waitForTimeout(500);
    await toWebp(context, await qr.screenshot({ animations: 'disabled' }), 'pix-qr');

    // 4. Estoque: só o que está acabando + entrada rápida
    await page.goto('/estoque?baixo=1');
    await page.waitForTimeout(300);
    await toWebp(context, await page.screenshot({ animations: 'disabled', clip: { x: 84, y: 0, width: 1196, height: 420 } }), 'estoque');
    await page.locator('button:has-text("Ajustar")').first().click();
    const drawer = page.getByRole('dialog');
    await expect(drawer).toContainText('Ajustar estoque');
    await drawer.locator('input[type="number"]').first().fill('12');
    await page.waitForTimeout(500);
    await toWebp(context, await drawer.screenshot({ animations: 'disabled' }), 'estoque-entrada', { x: 2, y: 0, w: 540, h: 540 });
    await page.keyboard.press('Escape');

    // 5. Caixa: conferência por forma de pagamento com diferença e a fita de fechamento
    await page.setViewportSize({ width: 1280, height: 1060 });
    await page.goto('/caixa');
    await page.locator('input[name="counted[cash]"]').fill('275,00');
    await page.fill('#difference_reason', 'Faltaram R$ 4,00 em moedas no troco da manhã');
    await page.waitForTimeout(400);
    const shot = await page.screenshot({ animations: 'disabled' });
    await toWebp(context, shot, 'caixa-conferencia', { x: 135, y: 288, w: 935, h: 740 });
    await toWebp(context, shot, 'caixa-fita', { x: 1097, y: 290, w: 473, h: 746 });
});

test.describe('assets em 2x', () => {
    test.use({ deviceScaleFactor: 2 });

    test('recibo térmico real (80 mm)', async ({ page, context }) => {
        await page.setViewportSize({ width: 420, height: 700 });
        await login(page);
        await page.goto('/recibos/2/termico?w=80');
        await page.addStyleTag({ content: '.no-print{display:none!important}' });
        await toWebp(context, await page.locator('body').screenshot({ animations: 'disabled' }), 'recibo-termico');
    });

    test('PDV mobile real', async ({ page, context }) => {
        await page.setViewportSize({ width: 390, height: 844 });
        await login(page);
        await page.click('button:has-text("Cappuccino cremoso")');
        await page.click('button:has-text("Pão de queijo mineiro")');
        await page.waitForTimeout(300);
        // Corta antes da barra de navegação flutuante, para mostrar só a venda e o botão de cobrar
        await toWebp(context, await page.screenshot({ animations: 'disabled' }), 'pdv-mobile', { x: 0, y: 0, w: 780, h: 1512 });
    });
});
