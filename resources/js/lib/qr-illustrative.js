/* QR ilustrativo (v4): SVG determinístico por semente, rotulado na tela.
   NÃO é um BR Code real — aponta visualmente para o recibo público. */

export function qrSvg(seedText) {
    let s = 0;
    for (const ch of String(seedText)) s = (s * 31 + ch.charCodeAt(0)) >>> 0;
    const rand = () => {
        s = (s * 1664525 + 1013904223) >>> 0;
        return s / 4294967296;
    };
    const n = 25;
    const cell = 4;
    const quiet = 2;
    const size = (n + quiet * 2) * cell;
    let rects = '';
    const dark = '#1c1917';
    const finder = (x, y) => {
        rects += `<rect x="${(x + quiet) * cell}" y="${(y + quiet) * cell}" width="${7 * cell}" height="${7 * cell}" fill="${dark}"/>`;
        rects += `<rect x="${(x + 1 + quiet) * cell}" y="${(y + 1 + quiet) * cell}" width="${5 * cell}" height="${5 * cell}" fill="#fff"/>`;
        rects += `<rect x="${(x + 2 + quiet) * cell}" y="${(y + 2 + quiet) * cell}" width="${3 * cell}" height="${3 * cell}" fill="${dark}"/>`;
    };
    const inFinder = (x, y) =>
        (x < 7 && y < 7) || (x >= n - 7 && y < 7) || (x < 7 && y >= n - 7);
    for (let y = 0; y < n; y++) {
        for (let x = 0; x < n; x++) {
            if (inFinder(x, y)) continue;
            if (rand() > 0.52) {
                rects += `<rect x="${(x + quiet) * cell}" y="${(y + quiet) * cell}" width="${cell}" height="${cell}" fill="${dark}"/>`;
            }
        }
    }
    finder(0, 0);
    finder(n - 7, 0);
    finder(0, n - 7);

    return `<svg viewBox="0 0 ${size} ${size}" role="img" aria-label="QR Code ilustrativo" xmlns="http://www.w3.org/2000/svg"><rect width="${size}" height="${size}" fill="#fff"/>${rects}</svg>`;
}
