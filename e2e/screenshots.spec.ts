import { test, expect, type Page } from '@playwright/test';
import fs from 'node:fs';
import path from 'node:path';

const outDir = path.join(process.cwd(), 'docs', 'screenshots');
const assetsDir = path.join(process.cwd(), 'docs', 'assets');

async function assertNoBrokenText(page: Page, label: string) {
    const body = await page.locator('body').innerText();
    for (const bad of ['lorem ipsum', 'undefined', 'NaN', '[object Object]']) {
        expect(body.toLowerCase(), `Texto quebrado (${bad}) em ${label}`).not.toContain(bad.toLowerCase());
    }
}

async function shot(page: Page, name: string, width: number, height: number, fullPage = false) {
    await page.setViewportSize({ width, height });
    await page.waitForTimeout(300);
    const file = path.join(outDir, `${name}.png`);
    await page.screenshot({ path: file, fullPage, animations: 'disabled' });
    return file;
}

test('gera capturas determinísticas do produto', async ({ page }) => {
    fs.mkdirSync(outDir, { recursive: true });
    fs.mkdirSync(assetsDir, { recursive: true });

    // Landing PT (desktop + mobile)
    await page.goto('/');
    await page.waitForLoadState('networkidle');
    await assertNoBrokenText(page, 'landing-pt');
    await shot(page, 'landing-desktop', 1440, 900, false);
    await shot(page, 'hero', 1440, 900, false);
    await shot(page, 'landing-mobile', 390, 844, false);

    // Landing EN
    await page.goto('/en');
    await page.waitForLoadState('networkidle');
    await assertNoBrokenText(page, 'landing-en');
    await shot(page, 'landing-en-desktop', 1440, 900, false);

    // Login
    await page.goto('/entrar');
    await assertNoBrokenText(page, 'login');

    // Login com seed
    await page.fill('#email', 'dono@exemplo.test');
    await page.fill('#password', 'SenhaForte123!');
    await page.click('button[type="submit"]');
    await expect(page).toHaveURL(/\/pdv/);
    await assertNoBrokenText(page, 'pdv');

    // PDV desktop
    await page.click('button:has-text("Café coado")');
    await page.click('button:has-text("Pão de queijo")');
    await shot(page, 'pdv-desktop', 1440, 900, false);

    // PDV mobile
    await shot(page, 'pdv-mobile', 390, 844, false);

    // Caixa
    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto('/caixa');
    await page.waitForLoadState('networkidle');
    await assertNoBrokenText(page, 'caixa');
    await shot(page, 'caixa-desktop', 1440, 900, false);

    // Estoque
    await page.goto('/estoque');
    await page.waitForLoadState('networkidle');
    await assertNoBrokenText(page, 'estoque');
    await shot(page, 'estoque-desktop', 1440, 900, false);

    // Vendas/recibo (pega primeira venda do seed via lista)
    await page.goto('/vendas');
    await page.waitForLoadState('networkidle');
    await assertNoBrokenText(page, 'vendas');
    await shot(page, 'vendas-desktop', 1440, 900, false);

    // Recibo: cria uma venda rápida para ter recibo determinístico
    await page.goto('/pdv');
    await page.click('button:has-text("Café coado")');
    const cart = page.getByTestId('pos-cart');
    await cart.locator('button:has-text("Cobrar")').click();
    const tender = page.getByTestId('tender-modal');
    await expect(tender).toBeVisible();
    await tender.locator('button:has-text("Dinheiro")').click();
    await tender.locator('button:has-text("Confirmar e emitir recibo")').click();
    await page.click('a:has-text("Ver recibo")');
    await expect(page.getByRole('heading', { level: 1 })).toContainText('Recibo');
    await assertNoBrokenText(page, 'recibo');
    await shot(page, 'recibo-desktop', 1440, 900, false);

    // OG image 1280x640 (landing hero area)
    await page.goto('/');
    await page.setViewportSize({ width: 1280, height: 640 });
    await page.waitForTimeout(300);
    await page.screenshot({ path: path.join(outDir, 'og.png'), animations: 'disabled' });

    expect(fs.existsSync(path.join(outDir, 'hero.png'))).toBeTruthy();
    expect(fs.existsSync(path.join(outDir, 'og.png'))).toBeTruthy();
});
