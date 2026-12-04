import fs from 'node:fs';
import path from 'node:path';
import { execFileSync } from 'node:child_process';

const root = process.cwd();
const designLogoDir = path.join(root, 'design', 'logo');
const publicBrandDir = path.join(root, 'public', 'brand');
fs.mkdirSync(designLogoDir, { recursive: true });
fs.mkdirSync(publicBrandDir, { recursive: true });

const receipt = (paper, line, total) => `  <path d="M17 11h30v42l-3.75-3.5L39.5 53l-3.75-3.5L32 53l-3.75-3.5L24.5 53l-3.75-3.5L17 53Z" fill="${paper}"/>
  <rect x="22" y="19" width="20" height="3" rx="1.5" fill="${line}"/>
  <rect x="22" y="26" width="13" height="3" rx="1.5" fill="${line}" opacity="0.55"/>
  <rect x="22" y="34" width="20" height="6" rx="3" fill="${total}"/>`;

const makeMark = (bg, paper, line, total) => `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64" fill="none">
  <rect width="64" height="64" rx="14" fill="${bg}"/>
${receipt(paper, line, total)}
</svg>
`;

const makeWordmark = (bg, paper, line, total, textCol) => `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 224 64" fill="none">
  <rect width="64" height="64" rx="14" fill="${bg}"/>
${receipt(paper, line, total)}
  <text x="80" y="43" fill="${textCol}" font-family="IBM Plex Sans, system-ui, sans-serif" font-size="30" font-weight="700" letter-spacing="-0.6">P.O.S.</text>
</svg>
`;

const files = {
  'mark-light.svg': makeMark('#C43E1C', '#F7F4EE', '#171614', '#C43E1C'),
  'mark-dark.svg': makeMark('#E2593A', '#FFF6F0', '#12100E', '#E2593A'),
  'mark-mono.svg': makeMark('#171614', '#F7F4EE', '#171614', '#171614'),
  'logo-light.svg': makeWordmark('#C43E1C', '#F7F4EE', '#171614', '#C43E1C', '#171614'),
  'logo-dark.svg': makeWordmark('#E2593A', '#FFF6F0', '#12100E', '#E2593A', '#F3EEE4'),
  'logo-mono.svg': makeWordmark('#171614', '#F7F4EE', '#171614', '#171614', '#171614'),
};

for (const [name, content] of Object.entries(files)) {
  fs.writeFileSync(path.join(designLogoDir, name), content);
  fs.writeFileSync(path.join(publicBrandDir, name), content);
}

// Copy favicon.svg to public
fs.writeFileSync(path.join(root, 'public', 'favicon.svg'), files['mark-light.svg']);

// Render PNGs (PWA 192, 512, maskable 512, apple-touch 180, OG 1280x640) via headless Chrome if available
const chrome = ['/usr/bin/google-chrome', '/usr/bin/chromium', '/usr/bin/chromium-browser'].find((p) => fs.existsSync(p));
if (chrome) {
  const renderPng = (html, w, h, outFiles) => {
    const tmp = path.join(designLogoDir, `_tmp_${w}x${h}.html`);
    fs.writeFileSync(tmp, html);
    const target = outFiles[0];
    execFileSync(chrome, [
      '--headless=new', '--disable-gpu', '--no-sandbox', '--hide-scrollbars',
      `--window-size=${w},${h}`, `--screenshot=${target}`, `file://${tmp}`,
    ], { stdio: 'pipe' });
    fs.unlinkSync(tmp);
    for (let i = 1; i < outFiles.length; i++) {
      fs.copyFileSync(target, outFiles[i]);
    }
  };

  const iconHtml = (size, pad = 0) => `<!doctype html><html><body style="margin:0;width:${size}px;height:${size}px;display:grid;place-items:center;background:#C43E1C;overflow:hidden;"><div style="width:${size - pad * 2}px;height:${size - pad * 2}px">${files['mark-light.svg']}</div></body></html>`;

  renderPng(iconHtml(192, 0), 192, 192, [
    path.join(designLogoDir, 'icon-192.png'),
    path.join(publicBrandDir, 'icon-192.png'),
  ]);
  renderPng(iconHtml(512, 0), 512, 512, [
    path.join(designLogoDir, 'icon-512.png'),
    path.join(publicBrandDir, 'icon-512.png'),
  ]);
  renderPng(iconHtml(512, 64), 512, 512, [
    path.join(designLogoDir, 'icon-512-maskable.png'),
    path.join(publicBrandDir, 'icon-512-maskable.png'),
  ]);
  renderPng(iconHtml(180, 0), 180, 180, [
    path.join(designLogoDir, 'apple-touch-icon.png'),
    path.join(publicBrandDir, 'apple-touch-icon.png'),
  ]);

  const ogHtml = `<!doctype html><html lang="pt-BR"><head><meta charset="utf-8"/><style>
    body{margin:0;width:1280px;height:640px;background:#171614;color:#F3EEE4;font-family:'IBM Plex Sans',system-ui,-apple-system,sans-serif;display:flex;align-items:center;justify-content:space-between;padding:72px 88px;box-sizing:border-box;}
    .left{max-width:740px;display:flex;flex-direction:column;gap:22px;}
    .brand{display:flex;align-items:center;gap:18px;font-size:32px;font-weight:800;letter-spacing:-0.02em;}
    h1{margin:0;font-size:62px;line-height:1.08;font-weight:800;letter-spacing:-0.03em;}
    p{margin:0;font-size:24px;line-height:1.4;color:#A8A196;}
    .pills{display:flex;gap:12px;margin-top:8px;}
    .pill{padding:10px 18px;border-radius:32px;background:#2B2824;color:#F08A6C;font-size:16px;font-weight:700;}
    .card{width:320px;background:#F7F4EE;color:#171614;border:1px solid #2B2824;border-radius:28px;padding:28px;display:flex;flex-direction:column;gap:16px;}
    .row{display:flex;justify-content:space-between;font-size:18px;color:#5E5A52;}
    .big{font-size:40px;font-weight:700;color:#C43E1C;font-variant-numeric:tabular-nums;}
  </style></head><body>
    <div class="left">
      <div class="brand"><div style="width:56px;height:56px">${files['mark-dark.svg']}</div><span>Point Of Sale · P.O.S.</span></div>
      <h1>Caixa aberto, venda rápida e fechamento sem susto.</h1>
      <p>PDV completo em Laravel: abertura e fechamento de caixa, estoque, recibo, Pix e API plugável.</p>
      <div class="pills"><span class="pill">Caixa e troco</span><span class="pill">Recibo 58/80mm</span><span class="pill">API v1 + Webhooks</span></div>
    </div>
    <div class="card">
      <div style="font-size:14px;color:#9F2E12;font-weight:700">Fechamento do dia</div>
      <div class="big">R$ 2.480,00</div>
      <div class="row"><span>Dinheiro</span><strong>R$ 640,00</strong></div>
      <div class="row"><span>Pix</span><strong>R$ 1.120,00</strong></div>
      <div class="row"><span>Cartão</span><strong>R$ 720,00</strong></div>
      <div style="border-top:1px dashed #CFC7B6;padding-top:12px;display:flex;justify-content:space-between;font-size:16px;"><span>Diferença</span><strong style="color:#0D6E48">R$ 0,00</strong></div>
    </div>
  </body></html>`;

  renderPng(ogHtml, 1280, 640, [
    path.join(designLogoDir, 'og.png'),
    path.join(publicBrandDir, 'og.png'),
  ]);
  console.log('Logos SVG, PNGs PWA e OG gerados em design/logo/ e public/brand/.');
} else {
  console.log('Logos SVG gerados (Chrome não encontrado para PNGs).');
}
