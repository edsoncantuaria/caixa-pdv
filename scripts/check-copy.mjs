import fs from 'node:fs';
import path from 'node:path';

const root = process.cwd();
const viewsDir = path.join(root, 'resources', 'views');

// Jargões proibidos na interface do lojista (exceto tela de Integrações/API e docs técnicos)
const forbidden = [
  /\bDashboard\b/i,
  /\bTenant\b/i,
  /\bSlug\b/i,
  /\bLorem ipsum\b/i,
  /\bTODO\b/,
  /\bFIXME\b/,
];

const walk = (dir) => {
  if (!fs.existsSync(dir)) return [];
  return fs.readdirSync(dir, { withFileTypes: true }).flatMap((entry) => {
    const full = path.join(dir, entry.name);
    if (entry.isDirectory()) return walk(full);
    return full.endsWith('.blade.php') ? [full] : [];
  });
};

const issues = [];
for (const file of walk(viewsDir)) {
  const rel = path.relative(root, file);
  if (rel.includes('integrations') || rel.includes('api-docs')) continue;
  const content = fs.readFileSync(file, 'utf8');
  for (const rx of forbidden) {
    const m = content.match(rx);
    if (m) issues.push(`${rel}: termo proibido "${m[0]}"`);
  }
}

if (issues.length > 0) {
  console.error('Checagem de copy falhou:\n' + issues.join('\n'));
  process.exit(1);
}
console.log('Copy OK: nenhum termo proibido encontrado nas telas do lojista.');
