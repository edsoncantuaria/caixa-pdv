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

test('jornada completa: cadastro, onboarding, venda mista com troco, recibo, sangria e fechamento com diferença', async ({ page }) => {
    const email = `loja.${Date.now()}@teste.local`;
    // Regra do produto: confirmações são modais do sistema, nunca diálogos nativos do navegador
    const nativeDialogs: string[] = [];
    page.on('dialog', async (d) => { nativeDialogs.push(d.message()); await d.dismiss(); });

    await page.goto('/');
    await expect(page.getByRole('heading', { level: 1 })).toContainText('Passe a venda');
    await expect(page.getByTestId('demo-card')).toBeVisible();
    await checkAxe(page, 'landing');

    // Mini-demo interativo da landing: 3 chips somam R$ 18,00 e o Zerar volta a 0
    await page.getByTestId('demo-chip-1').click();
    await page.getByTestId('demo-chip-6').click();
    await page.getByTestId('demo-chip-11').click();
    await expect(page.getByTestId('demo-total')).toContainText('18,00');
    await page.getByTestId('demo-reset').click();
    await expect(page.getByTestId('demo-total')).toContainText('0,00');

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

    // Busca ao vivo: digita, vê resultados, Enter adiciona o 1º e limpa o campo
    const search = page.locator('#pos_search');
    await search.fill('Café Especial');
    await expect(page.getByRole('listbox')).toBeVisible();
    const primeiro = page.getByRole('option').first();
    await expect(primeiro).toContainText('Café Especial');
    await search.press('Enter');
    await expect(page.getByTestId('pos-bag')).toContainText('Café Especial');
    await expect(search).toHaveValue('');

    // Favorito adiciona com toast discreto
    await page.getByLabel('Catálogo de produtos').locator('button:has-text("Café Especial")').click();
    await expect(page.locator('.toast').last()).toContainText('Café Especial adicionado · R$ 12,00');
    const bag = page.getByTestId('pos-bag');
    await expect(bag).toContainText('R$ 24,00');
    await checkAxe(page, 'pdv-desktop');

    // Sacola inline: +/− por item
    await bag.locator('button[aria-label^="Aumentar"]').click();
    await expect(bag).toContainText('R$ 36,00');

    // Venda mista: Pix R$ 10 + dinheiro R$ 14 sugerido, recebido R$ 20 (troco R$ 6)
    await page.getByTestId('open-pay').click();
    const sheet = page.getByTestId('pay-sheet');
    await expect(sheet).toBeVisible();
    await expect(sheet).toContainText('Receber R$ 36,00');

    await sheet.getByRole('button', { name: 'Pix' }).click();
    await expect(sheet).toContainText('venda coberta');
    // Venda coberta: tocar método de novo não faz nada (sem repetir método)
    await sheet.getByRole('button', { name: 'Dinheiro' }).click();
    await expect(sheet.getByRole('button', { name: 'Dinheiro' })).toHaveAttribute('aria-pressed', 'false');

    // Divide: Pix R$ 10 e o restante vai para o dinheiro
    await sheet.locator('input[aria-label="Valor em Pix"]').fill('10,00');
    await expect(sheet).toContainText('Faltam R$ 26,00');
    await sheet.getByRole('button', { name: 'Dinheiro' }).click();
    await expect(sheet).toContainText('Recebido');

    // Teclado "reais primeiro": 5 → 0 = R$ 50,00 (não R$ 5,00)
    const received = sheet.locator('#pay_received');
    await expect(received).toHaveValue('26,00'); // sugestão nasce com o que falta
    await sheet.getByRole('button', { name: '5', exact: true }).click();
    await expect(received).toHaveValue('5,00'); // o 1º dígito substitui a sugestão
    await sheet.getByRole('button', { name: '0', exact: true }).click();
    await expect(received).toHaveValue('50,00');
    await expect(sheet.getByTestId('pay-change')).toContainText('24,00'); // troco = recebido − linha de dinheiro (50 − 26)

    await expect(sheet.getByTestId('pay-confirm')).toContainText('Confirmar venda');
    await expect(sheet.getByTestId('pay-confirm')).toBeEnabled();
    await sheet.getByTestId('pay-confirm').click();
    await expect(sheet).toBeHidden();
    await expect(page.getByTestId('sale-done')).toContainText('Recibo R-000001');
    await expect(page.getByTestId('sale-done')).toContainText('Troco de R$ 24,00');
    await expect(bag).toContainText('Sacola vazia');
    await expect(page.locator('[data-testid="cart-total"]')).toContainText('0,00');

    // Abrir recibo
    await page.getByTestId('sale-done').locator('a:has-text("Ver recibo")').click();
    await expect(page.getByRole('heading', { level: 2, name: 'Mercearia E2E' })).toBeVisible();
    await expect(page.getByTestId('receipt')).toContainText('R-000001');
    await checkAxe(page, 'recibo');

    // Sangria e fechamento com diferença + justificativa obrigatória
    await page.goto('/caixa');
    await page.locator('summary', { hasText: 'Movimentações do turno' }).click();
    await page.fill('#mov_amount', '20,00');
    await page.fill('#mov_reason', 'Compra de troco');
    await page.click('button:has-text("Registrar movimentação")');
    await expect(page.locator('body')).toContainText('Compra de troco');

    // Esperado dinheiro = 100 (fundo) + 50 (recebido) − 24 (troco) − 20 (sangria) = 106,00; contagem abre preenchida
    const nota200 = page.locator('[data-testid="close-register"]');
    await expect(nota200).toBeVisible();
    await expect(page.locator('body')).toContainText('Contado');
    await expect(page.locator('body')).toContainText('Sem diferença');

    // Com diferença: sheet exige motivo antes de habilitar o botão
    await page.locator('summary', { hasText: 'Por forma de pagamento' }).click();
    await page.locator('input[name="counted[cash]"]').fill('100,00');
    await expect(page.getByTestId('close-diff')).toContainText('6,00');
    await page.getByTestId('close-register').click();
    const closeSheet = page.getByTestId('close-sheet');
    await expect(closeSheet).toContainText('Fechar com diferença');
    await expect(closeSheet.getByTestId('close-sheet-confirm')).toBeDisabled();
    await closeSheet.locator('#close_motivo').fill('Diferença de R$ 6,00 conferida no teste e2e');
    await expect(closeSheet.getByTestId('close-sheet-confirm')).toBeEnabled();
    await closeSheet.getByTestId('close-sheet-confirm').click();
    await expect(page.locator('body')).toContainText('fechado com sucesso');
    await expect(page.locator('body')).toContainText('-R$ 6,00');
    expect(nativeDialogs, 'nenhum alert/confirm nativo deve aparecer').toEqual([]);
});

test('fluxos do seed: busca ao vivo, favoritos, teclado com troco, estoque inline, contagem do fechamento e navegação entre recibos', async ({ page }) => {
    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto('/entrar');
    await page.fill('#email', 'dono@exemplo.test');
    await page.fill('#password', 'SenhaForte123!');
    await page.click('button[type="submit"]');
    await expect(page).toHaveURL(/\/pdv/);

    // Grade de 14 produtos SEMPRE à vista com categorias
    const grid = page.getByTestId('product-grid');
    await expect(grid).toBeVisible();
    const cards = grid.locator('button');
    await expect(cards).toHaveCount(14);

    // Busca ao vivo + Enter bipa e vende
    const search = page.locator('#pos_search');
    await search.fill('caf');
    await expect(page.getByRole('listbox')).toBeVisible();
    await expect(page.getByRole('option').first()).toContainText('Café');
    // A opção mostra nome e SKU em duas linhas; a sacola guarda só o nome
    const primeiroNome = (await page.getByRole('option').first().locator('span').first().innerText()).split('\n')[0];
    await search.press('Enter');
    await expect(search).toHaveValue('');
    const bag = page.getByTestId('pos-bag');
    await expect(bag).toContainText(primeiroNome);

    // Toast discreto no canto
    await page.getByLabel('Catálogo de produtos').locator('button:has-text("Brigadeiro artesanal")').click();
    await expect(page.locator('.toast').last()).toContainText('Brigadeiro artesanal (Unidade) adicionado');

    // Sacola inline: desconto rápido 10%
    await bag.locator('button:has-text("Desconto 10%")').click();
    await expect(bag).toContainText('Desconto');

    // Limpa a sacola para a sequência do teclado
    await bag.locator('button:has-text("Limpar")').click();
    await page.getByRole('alertdialog').getByRole('button', { name: 'Limpar sacola' }).click();
    await expect(bag).toContainText('Sacola vazia');

    // Teclado 5 → 0 = R$ 50,00 com troco R$ 43,50 numa venda de R$ 6,50
    await page.getByLabel('Catálogo de produtos').locator('button:has-text("Café coado")').click();
    await page.getByTestId('open-pay').click();
    const sheet = page.getByTestId('pay-sheet');
    await expect(sheet).toBeVisible();
    await sheet.getByRole('button', { name: 'Dinheiro' }).click();
    const received = sheet.locator('#pay_received');
    await expect(received).toHaveValue('6,50'); // sugestão = o que falta
    await sheet.getByRole('button', { name: '5', exact: true }).click();
    await sheet.getByRole('button', { name: '0', exact: true }).click();
    await expect(received).toHaveValue('50,00');
    await expect(sheet.getByTestId('pay-change')).toContainText('43,50');

    // Chips de troco rápido preenchem o recebido
    await sheet.locator('button:has-text("Exato")').click();
    await expect(received).toHaveValue('6,50');
    await sheet.locator('button:has-text("R$ 50")').click();
    await expect(received).toHaveValue('50,00');

    await sheet.getByTestId('pay-confirm').click();
    await expect(page.getByTestId('sale-done')).toContainText('R-000006');
    await expect(page.getByTestId('sale-done')).toContainText('Troco de R$ 43,50');

    // 2ª venda da sessão: sequência de recibo segue as vendas da sessão
    await page.getByLabel('Catálogo de produtos').locator('button:has-text("Brigadeiro artesanal")').click();
    await page.getByTestId('open-pay').click();
    const sheet2 = page.getByTestId('pay-sheet');
    await sheet2.getByRole('button', { name: 'Pix' }).click();
    await sheet2.getByTestId('pay-confirm').click();
    await expect(page.getByTestId('sale-done')).toContainText('R-000007');
    await expect(page.getByTestId('sale-done')).toContainText('Sem troco');

    // Estoque: chips 14 · 3 · 0, − / + inline com toast e recálculo dos chips
    await page.goto('/estoque');
    await expect(page.locator('body')).toContainText('14 produtos');
    const chipBaixos = page.getByRole('button', { name: /^Baixos/ });
    await expect(chipBaixos).toContainText('3');
    await chipBaixos.click();
    const lista = page.getByLabel('Produtos em estoque');
    const subirSuco = lista.getByRole('button', { name: 'Subir estoque de Suco natural de laranja' });
    await expect(subirSuco).toBeVisible();
    await expect(lista.getByRole('button', { name: 'Subir estoque de' })).toHaveCount(3);

    // − / + na linha: 4 → 5 com toast; segue baixo (mín. 6); três toques saem do baixo
    await subirSuco.click();
    await expect(page.locator('.toast').last()).toContainText('Suco natural de laranja: 4 → 5');
    await subirSuco.click();
    await subirSuco.click();
    await expect(page.locator('.toast').last()).toContainText('Suco natural de laranja: 6 → 7');
    await expect(chipBaixos).toContainText('2');

    // Estado vazio de filtro/busca com "Limpar filtros"
    await page.locator('input[aria-label="Buscar produtos"]').fill('zzz-nada');
    await expect(page.locator('body')).toContainText('Nenhum produto com esse filtro ou busca');
    await page.getByRole('button', { name: 'Limpar filtros' }).click();
    await expect(page.getByLabel('Produtos em estoque')).toContainText('Café coado');

    // Gaveta de detalhe abre pelo clique no NOME
    await page.getByLabel('Produtos em estoque').locator('button.stock-name', { hasText: 'Suco natural de laranja' }).click();
    const drawer = page.getByRole('dialog');
    await expect(drawer).toContainText('BEB-04');
    await expect(drawer).toContainText('7891000000042');
    await expect(drawer).toContainText('Estoque mínimo');
    await drawer.getByRole('button', { name: 'Fechar', exact: true }).click();
    await checkAxe(page, 'estoque');

    // Fechamento: contagem abre preenchida com o esperado do turno #2
    // (R$ 279,00 do seed + R$ 6,50 da venda R-000006 em dinheiro = R$ 285,50;
    // R-000007 foi no Pix e não altera a gaveta) e confere de cara
    await page.goto('/caixa');
    await expect(page.getByTestId('close-diff')).toContainText('0,00');
    await expect(page.locator('body')).toContainText('Sem diferença — caixa confere. Pode fechar o turno.');
    await expect(page.locator('body')).toContainText('285,50');
    await expect(page.locator('output').first()).toHaveText('1'); // 1 nota de 200
    const nota50 = page.getByRole('button', { name: 'Mais uma nota de 50' });
    await nota50.click();
    await expect(page.getByTestId('close-diff')).toContainText('50,00');
    await expect(page.locator('body')).toContainText('Sobra de R$ 50,00');
    await expect(page.locator('body')).toContainText('de R$ 285,50 esperado');

    // Confirmação direta sem diferença: volta a 0 e abre o sheet sem motivo
    await page.getByRole('button', { name: 'Menos uma nota de 50' }).click();
    await page.getByTestId('close-register').click();
    const closeSheet = page.getByTestId('close-sheet');
    await expect(closeSheet).toContainText('Fechar caixa #2');
    await expect(closeSheet.getByTestId('close-sheet-confirm')).toBeEnabled();
    await expect(closeSheet).toContainText('R$ 0,00 — sem diferença');
    await closeSheet.getByRole('button', { name: 'Fechar', exact: true }).click();
    await expect(closeSheet).toBeHidden();

    // Recibo: navegação entre as vendas do turno sem sair da tela
    await page.goto('/vendas');
    await page.locator('tr', { hasText: 'R-000005' }).locator('a:has-text("Abrir recibo")').click();
    await expect(page.getByTestId('receipt')).toContainText('R-000005');
    await expect(page.getByTestId('receipt')).toContainText('Mel silvestre puro');
    await page.getByTestId('receipt-code-R-000003').click();
    await expect(page.getByTestId('receipt')).toContainText('R-000003');
    await expect(page.getByTestId('receipt')).toContainText('Cappuccino cremoso');
    await expect(page.getByTestId('receipt')).toContainText('23,00');
    await page.getByTestId('receipt-next').click();
    await expect(page.getByTestId('receipt')).toContainText('R-000004');
    await expect(page.getByTestId('receipt')).toContainText('Troco');
    await expect(page.getByTestId('receipt')).toContainText('1,00');

    // Reimprimir diz "2ª via" e conta por venda (aqui estamos na R-000004)
    await expect(page.getByTestId('reprint-btn')).toContainText('2ª via');
    await page.getByTestId('reprint-btn').click();
    await page.waitForURL(/termico/);
    await page.goto('/vendas');
    await page.locator('tr', { hasText: 'R-000004' }).locator('a:has-text("Abrir recibo")').click();
    await expect(page.getByTestId('reprint-note')).toContainText('Reimpresso 1×');
    // Outra venda do turno segue sem reimpressão (contador isolado por venda)
    await page.getByTestId('receipt-code-R-000005').click();
    await expect(page.getByTestId('reprint-note')).toContainText('Ainda não reimpresso.');

    // window.print imprime SÓ o cupom
    await page.emulateMedia({ media: 'print' });
    await expect(page.locator('.appbar-shell')).toBeHidden();
    await expect(page.getByTestId('receipt')).toBeVisible();
    await page.emulateMedia({ media: 'screen' });
    await checkAxe(page, 'recibo');
});

test('mobile 390: favoritos em 2 colunas, barra fixa e sheet parando ANTES dela, zero overflow', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto('/entrar');
    await page.fill('#email', 'dono@exemplo.test');
    await page.fill('#password', 'SenhaForte123!');
    await page.click('button[type="submit"]');
    await expect(page).toHaveURL(/\/pdv/);

    const overflow = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
    expect(overflow, 'rolagem horizontal no PDV 390px').toBeLessThanOrEqual(0);

    // Favoritos em 2 colunas no celular: o 2º fica à direita do 1º e o 3º abre a linha de baixo
    const favs = page.getByRole('region', { name: 'Favoritos' }).locator('button');
    const first = await favs.first().boundingBox();
    const second = await favs.nth(1).boundingBox();
    const third = await favs.nth(2).boundingBox();
    expect(first && second && third).toBeTruthy();
    expect(second!.x).toBeGreaterThan(first!.x + first!.width * 0.5);
    expect(Math.abs(second!.y - first!.y)).toBeLessThan(first!.height * 0.5);
    expect(third!.y).toBeGreaterThanOrEqual(first!.y + first!.height * 0.5);

    // Barra fixa com total + Cobrar
    const bar = page.getByTestId('mobile-pay');
    await expect(bar).toBeVisible();
    await expect(bar).toBeDisabled(); // sacola vazia: desabilitado neutro, não mel lavado

    // Sheet de pagamento PARA ANTES da barra fixa
    await page.getByLabel('Catálogo de produtos').locator('button:has-text("Café coado")').click();
    await expect(bar).toBeEnabled();
    await bar.click();
    const sheet = page.getByTestId('pay-sheet');
    await expect(sheet).toBeVisible();
    const sheetBox = await sheet.boundingBox();
    const barBox = await page.locator('.mobile-bar').boundingBox();
    expect(sheetBox && barBox).toBeTruthy();
    expect(sheetBox!.y + sheetBox!.height).toBeLessThanOrEqual(barBox!.y + 1);

    // Pagamento completo no mobile: cash integral + confirmar
    await sheet.getByRole('button', { name: 'Dinheiro' }).click();
    await sheet.locator('button:has-text("Exato")').click();
    await sheet.getByTestId('pay-confirm').click();
    await expect(page.getByTestId('sale-done')).toContainText('Venda registrada');

    const overflow2 = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
    expect(overflow2, 'rolagem horizontal pós-venda em 390px').toBeLessThanOrEqual(0);

    for (const rota of ['/caixa', '/vendas', '/estoque']) {
        await page.goto(rota);
        const ov = await page.evaluate(() => document.documentElement.scrollWidth - document.documentElement.clientWidth);
        expect(ov, `rolagem horizontal em ${rota} no celular`).toBeLessThanOrEqual(0);
    }
    await checkAxe(page, 'pdv-mobile-estoque');
});

test('telas principais com seed: capturas reais em 1440 e 390', async ({ page }) => {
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
    await page.getByLabel('Catálogo de produtos').locator('button:has-text("Café coado")').click();
    await page.getByLabel('Catálogo de produtos').locator('button:has-text("Sanduíche natural")').click();
    await checkAxe(page, 'pdv-desktop');
    await page.screenshot({ path: path.join(outShots, 'pdv-1440.png'), animations: 'disabled' });
    await page.screenshot({ path: path.join(outLanding, 'pdv-desktop.webp'), type: 'jpeg', quality: 88, animations: 'disabled' });

    // Caixa
    await page.goto('/caixa');
    await checkAxe(page, 'caixa');
    await page.screenshot({ path: path.join(outLanding, 'caixa-desktop.webp'), type: 'jpeg', quality: 88, animations: 'disabled' });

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
