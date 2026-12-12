import fs from 'node:fs';
import path from 'node:path';

const root = process.cwd();
const tokensPath = path.join(root, 'design', 'tokens.json');
const cssOutPath = path.join(root, 'resources', 'css', 'tokens.css');
const checkMode = process.argv.includes('--check');

const tokens = JSON.parse(fs.readFileSync(tokensPath, 'utf8'));

function hexToRgb(hex) {
  const h = hex.replace('#', '');
  return [parseInt(h.slice(0, 2), 16), parseInt(h.slice(2, 4), 16), parseInt(h.slice(4, 6), 16)];
}
function relLum([r, g, b]) {
  const f = (c) => {
    const s = c / 255;
    return s <= 0.03928 ? s / 12.92 : ((s + 0.055) / 1.055) ** 2.4;
  };
  return 0.2126 * f(r) + 0.7152 * f(g) + 0.7152 * 0 + 0.0722 * f(b);
}
function contrast(a, b) {
  const la = relLum(hexToRgb(a));
  const lb = relLum(hexToRgb(b));
  const [hi, lo] = la > lb ? [la, lb] : [lb, la];
  return (hi + 0.05) / (lo + 0.05);
}

// Validate WCAG AA on critical pairs
// Note: both light and dark themes use the same dark palette (Bipra v5).
// The 'light' checks are kept for CI compatibility but the actual UI uses .dark.
// Semantic key trio: paid (success bg + success-text on it), pending (warning text on card), error (destructive-text on destructive)
const checks = [
  ['light fg/bg', tokens.color.light.foreground, tokens.color.light.background, 4.5],
  ['light muted/card', tokens.color.light['muted-foreground'], tokens.color.light.card, 4.5],
  ['light btn', tokens.color.light['primary-foreground'], tokens.color.light.primary, 4.5],
  ['light primary-text/bg', tokens.color.light['primary-text'], tokens.color.light.background, 4.5],
  ['light primary-text/card', tokens.color.light['primary-text'], tokens.color.light.card, 4.5],
  ['light success/card', tokens.color.light.success, tokens.color.light.card, 4.5],
  ['light success-text/success', tokens.color.light['success-text'], tokens.color.light.success, 4.5],
  ['light warning/card', tokens.color.light.warning, tokens.color.light.card, 4.5],
  ['light warning-text/card', tokens.color.light['warning-text'], tokens.color.light.card, 4.5],
  ['light info/card', tokens.color.light.info, tokens.color.light.card, 4.5],
  ['light destructive-text/card', tokens.color.light['destructive-text'], tokens.color.light.card, 4.5],
  ['dark fg/bg', tokens.color.dark.foreground, tokens.color.dark.background, 4.5],
  ['dark btn', tokens.color.dark['primary-foreground'], tokens.color.dark.primary, 4.5],
  ['dark destructive/white', '#FFFFFF', tokens.color.dark.destructive, 4.5],
  ['dark destructive-text/card', tokens.color.dark['destructive-text'], tokens.color.dark.card, 4.5],
  ['dark primary-text/card', tokens.color.dark['primary-text'], tokens.color.dark.card, 4.5],
];

for (const [label, a, b, min] of checks) {
  const ratio = contrast(a, b);
  if (ratio < min) {
    console.error(`FAIL WCAG ${label}: ${ratio.toFixed(2)}:1 < ${min}:1`);
    process.exit(1);
  }
}

const cssLines = [
  '/* Gerado automaticamente por scripts/gen-tokens.mjs a partir de design/tokens.json. Não edite à mão. */',
  ':root {',
  ...Object.entries(tokens.color.light).map(([k, v]) => `  --color-${k}: ${v};`),
  ...Object.entries(tokens.radius).map(([k, v]) => `  --radius-${k}: ${v};`),
  ...Object.entries(tokens.shadow).map(([k, v]) => `  --shadow-${k}: ${v};`),
  `  --font-sans: '${tokens.font.family}', system-ui, -apple-system, sans-serif;`,
  `  --font-mono: '${tokens.font.mono}', ui-monospace, SFMono-Regular, Menlo, monospace;`,
  '}',
  '',
  '.dark {',
  ...Object.entries(tokens.color.dark).map(([k, v]) => `  --color-${k}: ${v};`),
  '}',
  '',
];

const expected = cssLines.join('\n');

if (checkMode) {
  const actual = fs.existsSync(cssOutPath) ? fs.readFileSync(cssOutPath, 'utf8') : '';
  if (actual !== expected) {
    console.error('resources/css/tokens.css está desatualizado. Rode `npm run tokens`.');
    process.exit(1);
  }
  // Check Blade views for forbidden hardcoded gray classes or loose brand hexes
  const viewsDir = path.join(root, 'resources', 'views');
  const forbidden = [
    /\b(?:bg|text|border)-(?:slate|zinc|gray|neutral|stone|pink|rose|purple|indigo|violet)-\d{2,3}\b/,
  ];
  const walk = (dir) => {
    if (!fs.existsSync(dir)) return [];
    return fs.readdirSync(dir, { withFileTypes: true }).flatMap((entry) => {
      const full = path.join(dir, entry.name);
      if (entry.isDirectory()) return walk(full);
      return full.endsWith('.blade.php') ? [full] : [];
    });
  };
  const violations = [];
  for (const file of walk(viewsDir)) {
    if (file.includes(`${path.sep}pdf${path.sep}`)) continue;
    const content = fs.readFileSync(file, 'utf8');
    for (const rx of forbidden) {
      const m = content.match(rx);
      if (m) violations.push(`${path.relative(root, file)}: classe solta "${m[0]}"`);
    }
  }
  if (violations.length > 0) {
    console.error('Violações de tokens nas views:\n' + violations.join('\n'));
    process.exit(1);
  }
  console.log('Tokens OK (WCAG AA + CSS sincronizado + views limpas).');
} else {
  fs.mkdirSync(path.dirname(cssOutPath), { recursive: true });
  fs.writeFileSync(cssOutPath, expected);
  console.log('Gerado resources/css/tokens.css');
}
