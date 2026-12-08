import { test, expect, type Page } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { execFileSync } from 'node:child_process';
import fs from 'node:fs';

// Este fluxo cria vendas e fecha o turno; o banco E2E é recriado antes e depois
// para não deslocar números de recibo nem o caixa dos demais specs.
function reseedE2eDatabase() {
    // Com WAL, apagar também -wal/-shm: sobras do servidor travam o migrate:fresh.
    for (const suffix of ['', '-wal', '-shm']) fs.rmSync(`database/e2e.sqlite${suffix}`, { force: true });
    fs.writeFileSync('database/e2e.sqlite', '');
    execFileSync('php', ['artisan', 'migrate:fresh', '--seed', '--seeder=DemoStoreSeeder', '--force'], {
        env: { ...process.env, APP_ENV: 'testing', DB_CONNECTION: 'sqlite', DB_DATABASE: 'database/e2e.sqlite' },
        stdio: 'inherit',
    });
}

test.beforeAll(reseedE2eDatabase);
test.afterAll(reseedE2eDatabase);

async function loginAsOwner(page: Page) {
    await page.goto('/entrar');
    await page.fill('#email', 'dono@exemplo.test');
    await page.fill('#password', 'SenhaForte123!');
    await page.click('button[type="submit"]');
    await expect(page).toHaveURL(/\/pdv/);
    await page.waitForLoadState('networkidle');
}

async function addItem(page: Page, name: string) {
    const catalog = page.getByLabel('Catálogo de produtos');
    await catalog.locator(`button:has-text("${name}")`).first().click();
}

async function assertNoHorizontalOverflow(page: Page, label: string) {
    const overflow = await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth + 1);
    expect(overflow, `Overflow horizontal detectado em ${label}`).toBe(false);
}

test('ciclo completo: à vista, crédito 3x, parcial sem cliente, entrada+2x, fiado, baixas, perda, recibos e fechamento', async ({ page }) => {
    const consoleErrors: string[] = [];
    page.on('console', (msg) => {
        if (msg.type() === 'error') consoleErrors.push(msg.text());
    });
    page.on('pageerror', (err) => consoleErrors.push(err.message));

    await loginAsOwner(page);

    // 1. Venda à vista total (Pix)
    await addItem(page, 'Café coado');
    await page.getByTestId('open-pay').click();
    const sheet = page.getByTestId('pay-sheet');
    await expect(sheet).toBeVisible();
    await sheet.getByRole('button', { name: 'Pix' }).click();
    await sheet.getByTestId('pay-confirm').click();
    await expect(page.getByTestId('sale-done')).toBeVisible();

    // 2. Venda parcelada 3x no cartão de crédito + checagem axe e overflow no pay-sheet
    await addItem(page, 'Café em grãos torra média'); // R$ 34,90
    await page.getByTestId('open-pay').click();
    await sheet.getByRole('button', { name: 'Crédito' }).click();
    await sheet.getByTestId('credit-installments').selectOption('3');
    await expect(sheet.getByTestId('credit-installment-preview')).toContainText('3x de R$');

    // Auditoria axe + overflow no pay-sheet (desktop e mobile 390)
    await assertNoHorizontalOverflow(page, 'pay-sheet desktop');
    const paySheetAxe = await new AxeBuilder({ page }).include('[data-testid="pay-sheet"]').analyze();
    expect(paySheetAxe.violations, JSON.stringify(paySheetAxe.violations)).toEqual([]);

    await page.setViewportSize({ width: 390, height: 844 });
    await page.waitForTimeout(200);
    await assertNoHorizontalOverflow(page, 'pay-sheet mobile 390');
    await page.setViewportSize({ width: 1440, height: 900 });

    await sheet.getByTestId('pay-confirm').click();
    await expect(page.getByTestId('sale-done')).toBeVisible();
    await page.getByTestId('sale-done').getByRole('link', { name: 'Ver recibo' }).click();
    await expect(page.getByTestId('receipt')).toContainText('Crédito 3x de R$');

    // 3. Tentativa de fechar venda parcial SEM nome do cliente (deve falhar com mensagem clara)
    await page.goto('/pdv');
    await addItem(page, 'Mel silvestre puro'); // R$ 28,00
    await page.getByTestId('open-pay').click();
    await sheet.getByRole('button', { name: 'Pix' }).click();
    await sheet.getByLabel('Valor em Pix').fill('10,00');
    await sheet.getByTestId('toggle-receivable').click();
    await sheet.getByTestId('receivable-count').selectOption('2');
    await sheet.getByTestId('pay-confirm').click();
    await expect(sheet.getByTestId('pay-error')).toBeVisible();
    await expect(sheet.getByTestId('pay-error')).toContainText('nome do cliente');

    // 4. Venda com entrada (R$ 10,00 Pix) + resto (R$ 18,00) em 2 parcelas
    await sheet.getByTestId('pay-customer-name').fill('Beatriz Nogueira');
    await sheet.getByTestId('pay-confirm').click();
    await expect(page.getByTestId('sale-done')).toBeVisible();
    await page.getByTestId('sale-done').getByRole('link', { name: 'Ver recibo' }).click();
    await expect(page.getByTestId('receipt')).toContainText('PARCIAL');
    await expect(page.getByTestId('receipt')).toContainText('Beatriz Nogueira');
    await expect(page.getByTestId('receipt-installments')).toContainText('1/2');
    await expect(page.getByTestId('receipt-installments')).toContainText('2/2');
    const receiptAxe = await new AxeBuilder({ page }).analyze();
    expect(receiptAxe.violations, JSON.stringify(receiptAxe.violations)).toEqual([]);

    // 5. Fiado (entrada zero)
    await page.goto('/pdv');
    await addItem(page, 'Cappuccino cremoso'); // R$ 12,00
    await page.getByTestId('open-pay').click();
    await sheet.getByTestId('toggle-receivable').click();
    await sheet.getByTestId('pay-customer-name').fill('Eduardo Ramos');
    await sheet.getByTestId('pay-confirm').click();
    await expect(page.getByTestId('sale-done')).toBeVisible();
    await page.getByTestId('sale-done').getByRole('link', { name: 'Ver recibo' }).click();
    await expect(page.getByTestId('receipt')).toContainText('PARCIAL');
    await expect(page.getByTestId('receipt')).toContainText('Eduardo Ramos');

    // 6. Tela A receber: auditoria axe + overflow (desktop e mobile 390) + baixa da 1ª parcela de Beatriz
    await page.goto('/a-receber');
    await page.waitForLoadState('networkidle');
    await expect(page.getByTestId('receivables-list')).toContainText('Beatriz Nogueira');
    await expect(page.getByTestId('receivables-list')).toContainText('Eduardo Ramos');

    await assertNoHorizontalOverflow(page, 'a-receber desktop');
    const receivablesAxe = await new AxeBuilder({ page }).analyze();
    expect(receivablesAxe.violations, JSON.stringify(receivablesAxe.violations)).toEqual([]);

    await page.setViewportSize({ width: 390, height: 844 });
    await page.waitForTimeout(200);
    await assertNoHorizontalOverflow(page, 'a-receber mobile 390');
    await page.setViewportSize({ width: 1440, height: 900 });

    // Baixa da 1ª parcela (Beatriz 1/2) em Pix -> saldo cai de R$ 18,00 para R$ 9,00
    const row1 = page.locator('[data-testid^="receivable-row-"]', { hasText: 'Beatriz Nogueira' }).first();
    await row1.getByRole('button', { name: 'Dar baixa' }).click();
    const settleDialog = page.getByTestId('settle-dialog');
    await expect(settleDialog).toBeVisible();
    await settleDialog.locator('label', { hasText: 'Pix' }).click();
    await settleDialog.getByTestId('confirm-settle').click();

    await expect(page).toHaveURL(/\/a-receber\/\d+\/recibo/);
    await expect(page.getByTestId('installment-receipt')).toContainText('Beatriz Nogueira');
    await expect(page.getByTestId('installment-receipt')).toContainText('1/2');
    await expect(page.getByTestId('installment-receipt')).toContainText('R$ 9,00');
    await expect(page.getByTestId('installment-receipt')).toContainText('PARCELA PAGA');

    // 7. Baixa da 2ª (última) parcela de Beatriz em Dinheiro -> quita a venda!
    await page.goto('/a-receber');
    const row2 = page.locator('[data-testid^="receivable-row-"]', { hasText: 'Beatriz Nogueira' }).first();
    await row2.getByRole('button', { name: 'Dar baixa' }).click();
    await expect(settleDialog).toBeVisible();
    await settleDialog.locator('label', { hasText: 'Dinheiro' }).click();
    await settleDialog.getByTestId('confirm-settle').click();

    await expect(page.getByTestId('installment-receipt')).toContainText('VENDA QUITADA');
    await page.getByRole('link', { name: /Abrir recibo da venda/ }).click();
    await expect(page.getByTestId('receipt')).toContainText('QUITADA');

    // 8. Perda: venda com 1 parcela baixada, saldo restante encerrado com motivo
    await page.goto('/pdv');
    await addItem(page, 'Mel silvestre puro'); // R$ 28,00
    await page.getByTestId('open-pay').click();
    await sheet.getByTestId('toggle-receivable').click();
    await sheet.getByTestId('receivable-count').selectOption('2');
    await sheet.getByTestId('pay-customer-name').fill('Carlos Prado');
    await sheet.getByTestId('pay-confirm').click();
    await expect(page.getByTestId('sale-done')).toBeVisible();

    await page.goto('/a-receber');
    const lossRows = page.locator('[data-testid^="receivable-row-"]', { hasText: 'Carlos Prado' });
    await expect(lossRows.first().getByRole('button', { name: 'Perda' })).toHaveCount(0);
    await lossRows.first().getByRole('button', { name: 'Dar baixa' }).click();
    await settleDialog.getByTestId('confirm-settle').click();
    await expect(page.getByTestId('installment-receipt')).toBeVisible();

    await page.goto('/a-receber');
    await lossRows.first().getByRole('button', { name: 'Perda' }).click();
    const lossDialog = page.getByTestId('write-off-dialog');
    await expect(lossDialog).toContainText('R$ 14,00');
    await lossDialog.getByTestId('confirm-write-off').click(); // sem motivo: não envia
    await expect(lossDialog).toBeVisible();
    for (const [width, height] of [[390, 844], [1440, 900]]) {
        await page.setViewportSize({ width, height });
        await page.waitForTimeout(250);
        await assertNoHorizontalOverflow(page, `perda ${width}`);
        const lossAxe = await new AxeBuilder({ page }).analyze();
        expect(lossAxe.violations, JSON.stringify(lossAxe.violations)).toEqual([]);
        // O botão de confirmar não pode ficar atrás da barra inferior do celular.
        await lossDialog.getByTestId('confirm-write-off').click({ trial: true, timeout: 2000 });
    }
    await lossDialog.getByLabel('Motivo obrigatório').fill('Cliente não localizado');
    await lossDialog.getByTestId('confirm-write-off').click();
    await expect(page).toHaveURL(/status=lost/);
    await expect(page.getByTestId('receivables-list')).toContainText('Cliente não localizado');

    await page.getByTestId('receivables-list').getByRole('link', { name: /^R-/ }).first().click();
    await expect(page.getByTestId('receipt')).toContainText('ENCERRADA POR PERDA');
    await expect(page.getByTestId('write-off-note')).toContainText('Cliente não localizado');
    await page.goto('/relatorios');
    await expect(page.getByTestId('report-written-off')).toContainText('14,00');

    // 9. Fechamento de caixa com venda parcial (Eduardo Ramos ainda está parcial)
    await page.goto('/caixa');
    await page.waitForLoadState('networkidle');
    await page.locator('summary', { hasText: 'Resumo do turno' }).click();
    await expect(page.getByTestId('cash-partial-sales')).toContainText('Eduardo Ramos');
    await expect(page.getByTestId('cash-partial-sales')).toContainText('Parcial');
    await expect(page.getByTestId('close-diff')).toContainText('0,00');

    // 10. Fiado sem nenhum recebimento: com o caixa da venda fechado, a saída é a perda
    await page.goto('/a-receber');
    const fiadoRow = page.locator('[data-testid^="receivable-row-"]', { hasText: 'Eduardo Ramos' });
    await expect(fiadoRow.getByRole('button', { name: 'Perda' })).toHaveCount(0);
    await page.goto('/caixa');
    await page.getByTestId('close-register').click();
    await page.getByTestId('close-sheet-confirm').click();
    await expect(page.getByTestId('close-register')).toHaveCount(0);

    await page.goto('/a-receber');
    await fiadoRow.getByRole('button', { name: 'Perda' }).click();
    await lossDialog.getByLabel('Motivo obrigatório').fill('Fiado sem retorno');
    await lossDialog.getByTestId('confirm-write-off').click();
    await expect(page).toHaveURL(/status=lost/);
    await expect(page.getByTestId('receivables-list')).toContainText('Fiado sem retorno');

    expect(consoleErrors, `Erros de console: ${consoleErrors.join('; ')}`).toEqual([]);
});
