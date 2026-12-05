import { test, expect, type Page } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import fs from 'node:fs';
import path from 'node:path';

async function checkAxe(page: Page, label: string) {
    const results = await new AxeBuilder({ page })
        .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'])
        .analyze();
    const serious = results.violations.filter((v) => v.impact === 'serious' || v.impact === 'critical');
    expect(serious, `Violações axe sérias/críticas em ${label}: ${JSON.stringify(serious, null, 2)}`).toEqual([]);
}

test('jornada completa: cadastro, onboarding, venda mista, recibo, sangria e fechamento com diferença', async ({ page }) => {
    const email = `loja.${Date.now()}@teste.local`;
    // Regra do produto: confirmações são modais do sistema, nunca diálogos nativos do navegador
    const nativeDialogs: string[] = [];
    page.on('dialog', async (d) => { nativeDialogs.push(d.message()); await d.dismiss(); });

    await page.goto('/');
    await expect(page.getByRole('heading', { level: 1 })).toContainText('Passe a venda');
    await expect(page.locator('#vende')).toContainText('Criar minha loja');
    await checkAxe(page, 'landing');

    // Criar conta
    await page.goto('/criar-conta');
    await page.fill('#store_name', 'Mercearia E2E');
    await page.fill('#name', 'Edson Teste');
    await page.fill('#email', email);
    await page.fill('#password', 'SenhaForte123!');
    await page.fill('#password_confirmation', 'SenhaForte123!');
    await page.fill('#pin', '4321');
    await page.click('button[type="submit"]');

    await expect(page).toHaveURL(/\/primeiros-passos/);
    await checkAxe(page, 'onboarding');

    // Cadastrar produto rápido no onboarding
    await page.fill('#ob_prod', 'Café Especial');
    await page.fill('#ob_price', '12,00');
    await page.fill('#ob_qty', '15');
    await page.click('button:has-text("Adicionar produto")');
    await expect(page.locator('body')).toContainText('1 cadastrado');

    // Abrir caixa e ir para PDV
    await page.fill('#ob_float', '100,00');
    await page.click('button:has-text("Ir para a Venda rápida")');
    await expect(page).toHaveURL(/\/pdv/);

    // Adicionar 2x Café Especial (R$ 24,00) e pagar misto: Pix R$ 10 + Dinheiro R$ 20 (Troco R$ 6)
    await page.click('button:has-text("Café Especial")');
    await page.click('button:has-text("Café Especial")');
    const cart = page.getByTestId('pos-cart');
    await expect(cart).toContainText('R$ 24,00');
    await cart.locator('button:has-text("Cobrar")').click();

    const tender = page.getByTestId('tender-modal');
    await expect(tender).toBeVisible();
    await tender.locator('input[placeholder="Valor parcial ou recebido"]').fill('10,00');
    await tender.locator('button:has-text("+ Somar")').click();

    await tender.locator('button:has-text("Dinheiro")').click();
    await tender.locator('input[placeholder="Valor parcial ou recebido"]').fill('20,00');
    await tender.locator('button:has-text("+ Somar")').click();
    await expect(tender).toContainText('Troco a devolver');
    await expect(tender).toContainText('R$ 6,00');

    await tender.locator('button:has-text("Confirmar e emitir recibo")').click();
    await expect(page.locator('body')).toContainText('Venda concluída');
    await expect(page.locator('body')).toContainText('R-000001');

    // Abrir recibo
    await page.click('a:has-text("Ver recibo")');
    await expect(page.getByRole('heading', { level: 1 })).toContainText('Recibo R-000001');
    await checkAxe(page, 'recibo');

    // Sangria e fechamento com diferença + justificativa
    await page.goto('/caixa');
    await page.fill('#mov_amount', '20,00');
    await page.fill('#mov_reason', 'Compra de troco');
    await page.click('button:has-text("Registrar movimentação")');
    await expect(page.locator('body')).toContainText('Compra de troco');

    // Esperado dinheiro = 100 + (20 - 6) - 20 = 94,00; informar 90,00 (-4,00) com justificativa
    await page.locator('input[name="counted[cash]"]').fill('90,00');
    await page.fill('#difference_reason', 'Diferença de R$ 4,00 conferida no teste e2e');
    console.log('DBG', JSON.stringify(await page.evaluate(() => { const f = document.querySelector('form[action*="fechar"]') as any; const d = (window as any).Alpine.$data(f); return { exp: d.exp, counted: JSON.parse(JSON.stringify(d.counted)), tot: d.totalDiff, input: (document.querySelector('input[name="counted[cash]"]') as HTMLInputElement).value }; })));
    await page.click('button:has-text("Fechar e travar caixa")');
    await expect(page.getByRole('alertdialog')).toContainText('Há diferença de');
    await page.getByRole('alertdialog').getByRole('button', { name: 'Fechar caixa' }).click();
    await expect(page.locator('body')).toContainText('fechado com sucesso');
    await expect(page.locator('body')).toContainText('-R$ 4,00');
    expect(nativeDialogs, 'nenhum alert/confirm nativo deve aparecer').toEqual([]);
});

test('telas principais com seed: acessibilidade axe e capturas reais em 1440 e 390', async ({ page }) => {
    const outLanding = path.join(process.cwd(), 'public', 'landing');
    const outShots = path.join(process.cwd(), 'docs', 'screenshots');
    fs.mkdirSync(outLanding, { recursive: true });
    fs.mkdirSync(outShots, { recursive: true });

    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto('/entrar');
    await checkAxe(page, 'login');

    await page.fill('#email', 'dono@exemplo.test');
    await page.fill('#password', 'SenhaForte123!');
    await page.click('button[type="submit"]');
    await expect(page).toHaveURL(/\/pdv/);

    // Monta sacola para print rico do PDV
    await page.click('button:has-text("Café coado")');
    await page.click('button:has-text("Sanduíche natural")');
    await checkAxe(page, 'pdv-desktop');
    await page.screenshot({ path: path.join(outShots, 'pdv-1440.png'), animations: 'disabled' });
    await page.screenshot({ path: path.join(outLanding, 'pdv-desktop.webp'), type: 'jpeg', quality: 88, animations: 'disabled' });

    // Caixa
    await page.goto('/caixa');
    await checkAxe(page, 'caixa');
    await page.screenshot({ path: path.join(outLanding, 'caixa-desktop.webp'), type: 'jpeg', quality: 88, animations: 'disabled' });

    // Estoque
    await page.goto('/estoque');
    await checkAxe(page, 'estoque');
    await page.locator('button:has-text("Ajustar")').first().click();
    await expect(page.getByRole('dialog')).toContainText('Ajustar estoque');
    await page.waitForTimeout(400);
    await checkAxe(page, 'estoque-ajuste');
    await page.keyboard.press('Escape');

    // Relatórios
    await page.goto('/relatorios');
    await checkAxe(page, 'relatorios');
    await page.screenshot({ path: path.join(outLanding, 'relatorios-desktop.webp'), type: 'jpeg', quality: 88, animations: 'disabled' });

    // Integrações
    await page.goto('/integracoes');
    await checkAxe(page, 'integracoes');

    // Configurações
    await page.goto('/configuracoes');
    await checkAxe(page, 'configuracoes');
    await page.locator('button:has-text("Desativar")').first().click();
    await expect(page.getByRole('alertdialog')).toContainText('Desativar');
    await page.waitForTimeout(400);
    await checkAxe(page, 'confirmacao-do-sistema');
    await page.getByRole('alertdialog').getByRole('button', { name: 'Cancelar' }).click();
    await expect(page.getByRole('alertdialog')).toBeHidden();

    // Mobile 390x844
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto('/pdv');
    await checkAxe(page, 'pdv-mobile');
    await page.screenshot({ path: path.join(outShots, 'pdv-390.png'), animations: 'disabled' });
    await page.screenshot({ path: path.join(outLanding, 'pdv-mobile.webp'), type: 'jpeg', quality: 88, animations: 'disabled' });

    // Nenhuma tela autenticada pode gerar rolagem horizontal no celular
    for (const rota of ['/pdv', '/caixa', '/vendas', '/estoque', '/relatorios', '/integracoes', '/configuracoes']) {
        await page.goto(rota);
        const overflow = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
        expect(overflow, `rolagem horizontal em ${rota} no celular`).toBeLessThanOrEqual(0);
    }

    // Landing atualizada com os prints reais em 1440 e 390
    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto('/');
    await page.screenshot({ path: path.join(outShots, 'hero.png'), animations: 'disabled' });

    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto('/');
    await page.screenshot({ path: path.join(outShots, 'mobile.png'), animations: 'disabled' });
});

test('onboarding: busca de CNPJ preenche nome e cidade da loja', async ({ page }) => {
    await page.route('**/consulta/cnpj/*', (route) => route.fulfill({
        json: { cnpj: '11.222.333/0001-81', razao_social: 'PADARIA DO CEDRO LTDA', nome_fantasia: 'Padaria do Cedro', situacao: 'ATIVA', municipio: 'NITEROI', uf: 'RJ', logradouro: 'RUA DAS FLORES' },
    }));

    await page.goto('/criar-conta');
    await page.fill('#store_name', 'Loja CNPJ');
    await page.fill('#name', 'Dono CNPJ');
    await page.fill('#email', `cnpj.${Date.now()}@teste.local`);
    await page.fill('#password', 'SenhaForte123!');
    await page.fill('#password_confirmation', 'SenhaForte123!');
    await page.fill('#pin', '4321');
    await page.click('button[type="submit"]');
    await expect(page).toHaveURL(/\/primeiros-passos/);

    await page.fill('#ob_name', '');
    await page.fill('#ob_city', '');
    await page.fill('#ob_doc', '11222333000181');
    await expect(page.locator('#ob_doc')).toHaveValue('11.222.333/0001-81');
    await page.getByRole('button', { name: 'Buscar CNPJ' }).click();

    await expect(page.locator('#ob_name')).toHaveValue('Padaria do Cedro');
    await expect(page.locator('#ob_city')).toHaveValue('Niteroi');
    await expect(page.locator('#ob_doc_status')).toContainText('PADARIA DO CEDRO LTDA — situação ativa — NITEROI/RJ');
    await checkAxe(page, 'onboarding com consulta de CNPJ');
});

test('entrada de mercadoria por XML de NF-e: prévia, vínculo, aplicação com modal e histórico', async ({ page }) => {
    const nativeDialogs: string[] = [];
    page.on('dialog', async (d) => { nativeDialogs.push(d.message()); await d.dismiss(); });

    await page.goto('/entrar');
    await page.fill('#email', 'dono@exemplo.test');
    await page.fill('#password', 'SenhaForte123!');
    await page.click('button[type="submit"]');
    await expect(page).toHaveURL(/\/pdv/);

    await page.goto('/estoque');
    await page.getByRole('link', { name: 'Entrada por NF-e' }).click();
    await expect(page).toHaveURL(/\/estoque\/nfe$/);
    await expect(page.getByRole('heading', { level: 1 })).toContainText('Entrada por NF-e');
    await checkAxe(page, 'nfe-upload');

    // XML inválido mostra erro claro
    await page.locator('#xml_text').fill('<nfeProc><NFe><infNFe></nfeProc>');
    await page.getByRole('button', { name: 'Ler XML e ver prévia' }).click();
    await expect(page.locator('body')).toContainText('não é um XML de NF-e válido');

    // Envia o fixture válido
    await page.locator('#xml_file').setInputFiles(path.join(process.cwd(), 'database/fixtures/nfe/nfe-exemplo.xml'));
    await page.getByRole('button', { name: 'Ler XML e ver prévia' }).click();
    await expect(page).toHaveURL(/\/estoque\/nfe\/previa/);
    await expect(page.getByRole('heading', { level: 1 })).toContainText('Conferir nota');
    await expect(page.locator('body')).toContainText('DISTRIBUIDORA EXEMPLO LTDA');
    await expect(page.locator('#access_key_display')).toHaveValue('3526 0312 3456 7800 0199 5500 1000 0012 3410 0001 2348');
    await expect(page.locator('body')).toContainText('CAFE TORRADO 500G');
    await expect(page.locator('body')).toContainText('fracionada');
    await checkAxe(page, 'nfe-previa');

    // Item 0: criar produto novo (sem correspondência)
    await page.locator('select[name="items[0][action]"]').selectOption('create');
    await page.locator('input[name="items[0][sell_price]"]').fill('9,90');

    // Item 1: criar produto novo
    await page.locator('select[name="items[1][action]"]').selectOption('create');
    await page.locator('input[name="items[1][sell_price]"]').fill('18,90');

    // Item 2: ignorar
    await page.locator('select[name="items[2][action]"]').selectOption('ignore');

    // Item 3 (fracionado): criar como 3 unidades
    await page.locator('select[name="items[3][action]"]').selectOption('create');
    await page.locator('input[name="items[3][qty]"]').fill('3');
    await page.locator('input[name="items[3][sell_price]"]').fill('49,90');

    await page.getByRole('button', { name: 'Dar entrada selecionados' }).click();
    const dialog = page.getByRole('alertdialog');
    await expect(dialog).toContainText('3 itens selecionados');
    await expect(dialog).toContainText('estoque');
    await dialog.getByRole('button', { name: 'Dar entrada' }).click();

    await expect(page).toHaveURL(/\/estoque\/nfe\/notas/);
    await expect(page.locator('body')).toContainText('Entrada por NF-e concluída');
    await expect(page.locator('body')).toContainText('DISTRIBUIDORA EXEMPLO LTDA');
    await expect(page.locator('body')).toContainText('1234');
    await checkAxe(page, 'nfe-historico');

    // Confere estoque atualizado
    await page.goto('/estoque');
    await expect(page.locator('body')).toContainText('CAFE TORRADO 500G');
    await expect(page.locator('body')).toContainText('ACUCAR REFINADO 1KG');

    expect(nativeDialogs, 'nenhum alert/confirm nativo deve aparecer').toEqual([]);
});

test('entrada por NF-e: responsivo 1440/768/360 sem rolagem horizontal', async ({ page }) => {
    await page.goto('/entrar');
    await page.fill('#email', 'dono@exemplo.test');
    await page.fill('#password', 'SenhaForte123!');
    await page.click('button[type="submit"]');
    await expect(page).toHaveURL(/\/pdv/);

    for (const viewport of [
        { width: 1440, height: 900 },
        { width: 768, height: 1024 },
        { width: 360, height: 740 },
    ]) {
        await page.setViewportSize(viewport);

        await page.goto('/estoque/nfe');
        let overflow = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
        expect(overflow, `rolagem horizontal em /estoque/nfe ${viewport.width}px`).toBeLessThanOrEqual(1);

        await page.goto('/estoque/nfe/notas');
        overflow = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
        expect(overflow, `rolagem horizontal em /estoque/nfe/notas ${viewport.width}px`).toBeLessThanOrEqual(1);
    }
});
