import { test, expect, type Page } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';

async function axeSerious(page: Page, label: string) {
    const results = await new AxeBuilder({ page })
        .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'])
        .analyze();
    // Todas as violações contam na landing (não só sérias/críticas): ela é a vitrine pública
    expect(results.violations, `Violações axe em ${label}: ${JSON.stringify(results.violations, null, 2)}`).toEqual([]);
}

async function loadAllImages(page: Page) {
    await page.evaluate(async () => {
        const imgs = [...document.images];
        imgs.forEach((i) => { i.loading = 'eager'; });
        await Promise.all(imgs.map((i) => i.decode().catch(() => undefined)));
    });
}

for (const [name, url, h1] of [
    ['pt', '/', 'Passe a venda'],
    ['en', '/en', 'Ring up the sale'],
] as const) {
    for (const scheme of ['light', 'dark'] as const) {
        test(`landing ${name} ${scheme}: axe limpo, imagens ok, sem credencial na tela`, async ({ browser }) => {
            const ctx = await browser.newContext({ colorScheme: scheme, viewport: { width: 1440, height: 900 } });
            const page = await ctx.newPage();
            await page.goto(url);
            await expect(page.getByRole('heading', { level: 1 })).toContainText(h1);
            await loadAllImages(page);
            await axeSerious(page, `${name}/${scheme}`);

            const broken = await page.evaluate(() => [...document.images].filter((i) => !i.naturalWidth).map((i) => i.src));
            expect(broken).toEqual([]);

            const body = await page.locator('body').innerText();
            expect(body).not.toContain('SenhaForte');
            expect(body).not.toContain('@exemplo.test');
            await ctx.close();
        });
    }
}

for (const width of [360, 768, 1440]) {
    test(`landing sem rolagem horizontal em ${width}px (pt e en)`, async ({ browser }) => {
        const ctx = await browser.newContext({ viewport: { width, height: 800 } });
        const page = await ctx.newPage();
        for (const url of ['/', '/en']) {
            await page.goto(url);
            await loadAllImages(page);
            const { sw, cw } = await page.evaluate(() => ({ sw: document.documentElement.scrollWidth, cw: document.documentElement.clientWidth }));
            expect(sw, `${url} em ${width}px`).toBeLessThanOrEqual(cw);
        }
        await ctx.close();
    });
}

test('landing: troca de idioma, índice da fita e alternância de tema', async ({ page }) => {
    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto('/');
    await page.getByRole('link', { name: 'English version' }).first().click();
    await expect(page).toHaveURL(/\/en$/);
    await expect(page.locator('html')).toHaveAttribute('lang', 'en');
    await page.getByRole('link', { name: 'versão em português' }).first().click();
    await expect(page.locator('html')).toHaveAttribute('lang', 'pt-BR');

    // O índice marca a seção visível
    const nav = page.getByRole('navigation', { name: 'Seções da página' });
    await expect(nav.locator('a[aria-current="location"]')).toContainText('Vende');
    await page.locator('#fecha').scrollIntoViewIfNeeded();
    await page.evaluate(() => document.querySelector('#fecha')!.scrollIntoView());
    await expect(nav.locator('a[aria-current="location"]')).toContainText('Fecha');

    // Tema: alterna a classe .dark na raiz
    const before = await page.evaluate(() => document.documentElement.classList.contains('dark'));
    await page.getByRole('button', { name: 'Alternar tema claro e escuro' }).first().click();
    const after = await page.evaluate(() => document.documentElement.classList.contains('dark'));
    expect(after).toBe(!before);
});

test('landing: foco visível no teclado e atalho para o conteúdo', async ({ page }) => {
    await page.setViewportSize({ width: 1440, height: 900 });
    await page.goto('/');
    await page.keyboard.press('Tab');
    const skip = page.getByRole('link', { name: 'Ir para o conteúdo' });
    await expect(skip).toBeFocused();
    await expect(skip).toBeVisible();
    for (let i = 0; i < 4; i++) await page.keyboard.press('Tab');
    const outline = await page.evaluate(() => getComputedStyle(document.activeElement!).outlineStyle);
    expect(outline).not.toBe('none');
});

test('landing: assinatura anima sem reduced-motion e fica estática com reduced-motion', async ({ browser }) => {
    // Sem reduced-motion: a assinatura (fita imprimindo) tem animação
    const ctx = await browser.newContext({ viewport: { width: 1440, height: 900 }, reducedMotion: 'no-preference' });
    const page = await ctx.newPage();
    await page.goto('/');
    const sig = page.locator('.hero-tape-print').first();
    await expect(sig).toBeVisible();
    const animName = await sig.evaluate((el) => getComputedStyle(el).animationName);
    expect(animName).not.toBe('none');
    await ctx.close();

    // Com reduced-motion: nada anima
    const ctx2 = await browser.newContext({ viewport: { width: 1440, height: 900 }, reducedMotion: 'reduce' });
    const page2 = await ctx2.newPage();
    await page2.goto('/');
    const sig2 = page2.locator('.hero-tape-print').first();
    await expect(sig2).toBeVisible();
    const animName2 = await sig2.evaluate((el) => getComputedStyle(el).animationName);
    expect(animName2 === 'none' || animName2 === '').toBeTruthy();
    const transform = await sig2.evaluate((el) => getComputedStyle(el).transform);
    // sem deslocamento forçado pela animação (matrix identidade ou none)
    expect(['none', 'matrix(1, 0, 0, 1, 0, 0)']).toContain(transform);
    await ctx2.close();
});

test('landing: meta description, OG, canonical e hreflang presentes (pt e en)', async ({ page }) => {
    for (const [url, canonical] of [['/', '/'], ['/en', '/en']] as const) {
        await page.goto(url);
        const desc = await page.locator('meta[name="description"]').getAttribute('content');
        expect(desc && desc.length).toBeGreaterThan(30);
        const ogTitle = await page.locator('meta[property="og:title"]').getAttribute('content');
        const ogImage = await page.locator('meta[property="og:image"]').getAttribute('content');
        expect(ogTitle).toBeTruthy();
        expect(ogImage).toContain('og.png');
        const canon = await page.locator('link[rel="canonical"]').getAttribute('href');
        expect(canon).toContain(canonical === '/' ? '' : '/en');
        const hreflangs = await page.locator('link[rel="alternate"][hreflang]').count();
        expect(hreflangs).toBeGreaterThanOrEqual(2);
    }
});

test('landing: links e CTAs internos resolvem', async ({ page, request }) => {
    await page.goto('/');
    const hrefs = await page.evaluate(() => {
        return [...document.querySelectorAll('a[href]')]
            .map((a) => (a as HTMLAnchorElement).getAttribute('href') || '')
            .filter((h) => h.startsWith('/') && !h.startsWith('//'));
    });
    const unique = [...new Set(hrefs)].filter((h) => !h.startsWith('/#'));
    for (const href of unique) {
        const res = await request.get(href);
        expect(res.status(), `Link interno ${href}`).toBeLessThan(400);
    }
    // âncoras da página existem
    const anchors = await page.evaluate(() => {
        return [...document.querySelectorAll('a[href^="#"]')].map((a) => a.getAttribute('href') || '');
    });
    for (const a of [...new Set(anchors)]) {
        if (a === '#') continue;
        const exists = await page.locator(a).count();
        expect(exists, `Âncora ${a}`).toBeGreaterThan(0);
    }
});

test('landing: contraste calculado de links e botões visíveis (WCAG AA)', async ({ page }) => {
    await page.goto('/');
    await page.setViewportSize({ width: 1440, height: 900 });

    const failures = await page.evaluate(() => {
        function parseColor(c: string): [number, number, number, number] {
            const m = c.match(/rgba?\(([^)]+)\)/);
            if (!m) return [0, 0, 0, 1];
            const parts = m[1].split(',').map((x) => parseFloat(x.trim()));
            return [parts[0] ?? 0, parts[1] ?? 0, parts[2] ?? 0, parts[3] ?? 1];
        }
        function srgbToLin(v: number) { v /= 255; return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4); }
        function luminance([r, g, b]: number[]) { return 0.2126 * srgbToLin(r) + 0.7152 * srgbToLin(g) + 0.0722 * srgbToLin(b); }
        function blend(fg: number[], bg: number[]) {
            const a = fg[3];
            return [fg[0] * a + bg[0] * (1 - a), fg[1] * a + bg[1] * (1 - a), fg[2] * a + bg[2] * (1 - a), 1];
        }
        function effectiveBg(el: Element): number[] {
            let cur: Element | null = el;
            let bg: number[] = [255, 255, 255, 1];
            const chain: Element[] = [];
            while (cur) { chain.unshift(cur); cur = cur.parentElement; }
            for (const node of chain) {
                const c = parseColor(getComputedStyle(node).backgroundColor);
                if (c[3] > 0) bg = blend(c, bg);
            }
            return bg;
        }
        function ratio(fg: number[], bg: number[]) {
            const L1 = luminance(fg); const L2 = luminance(bg);
            const lighter = Math.max(L1, L2); const darker = Math.min(L1, L2);
            return (lighter + 0.05) / (darker + 0.05);
        }

        const els = [...document.querySelectorAll('a, button')].filter((el) => {
            const r = el.getBoundingClientRect();
            const s = getComputedStyle(el);
            return r.width > 0 && r.height > 0 && s.visibility !== 'hidden' && s.opacity !== '0';
        });
        const bad: string[] = [];
        for (const el of els) {
            const s = getComputedStyle(el);
            const fg = parseColor(s.color);
            const bg = effectiveBg(el);
            const cr = ratio(fg, bg);
            const fontSize = parseFloat(s.fontSize);
            const weight = parseInt(s.fontWeight || '400', 10);
            const large = fontSize >= 18 || (fontSize >= 14 && weight >= 700);
            const min = large ? 3 : 4.5;
            if (cr < min) {
                const text = (el.textContent || '').trim().replace(/\s+/g, ' ').slice(0, 40);
                bad.push(`${el.tagName.toLowerCase()} "${text}" ratio=${cr.toFixed(2)} < ${min}`);
            }
        }
        return bad;
    });

    expect(failures, `Contraste insuficiente:\n${failures.join('\n')}`).toEqual([]);
});
