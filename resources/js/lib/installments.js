import { formatBrl } from './money';

export const MIN_INSTALLMENTS = 1;
export const MAX_INSTALLMENTS = 12;

/**
 * Divide um valor em centavos em N parcelas (1..12).
 * Qualquer resto da divisão inteira vai para a primeira parcela.
 */
export function splitInstallmentsCents(totalCents, count) {
    const safeTotal = Math.max(0, Math.round(Number(totalCents) || 0));
    const safeCount = Math.min(MAX_INSTALLMENTS, Math.max(MIN_INSTALLMENTS, Math.round(Number(count) || 1)));

    if (safeTotal === 0) {
        return [];
    }

    const base = Math.floor(safeTotal / safeCount);
    const remainder = safeTotal % safeCount;

    if (base === 0 && safeCount > 1) {
        return [safeTotal];
    }

    const parts = [];
    for (let i = 0; i < safeCount; i += 1) {
        parts.push(base + (i === 0 ? remainder : 0));
    }

    return parts;
}

/**
 * Retorna data ISO (YYYY-MM-DD) somando daysAhead dias a partir de baseDate.
 */
export function defaultDueDateIso(daysAhead = 30, baseDate = new Date()) {
    const dt = new Date(baseDate.getFullYear(), baseDate.getMonth(), baseDate.getDate() + daysAhead);
    const y = dt.getFullYear();
    const m = String(dt.getMonth() + 1).padStart(2, '0');
    const d = String(dt.getDate()).padStart(2, '0');

    return `${y}-${m}-${d}`;
}

/**
 * Soma dias a uma data YYYY-MM-DD sem deslocamento de fuso.
 */
export function addDaysIso(isoDate, days) {
    const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(isoDate || '').trim());
    if (!match) {
        return defaultDueDateIso(days);
    }

    const dt = new Date(Number(match[1]), Number(match[2]) - 1, Number(match[3]) + days);
    const y = dt.getFullYear();
    const m = String(dt.getMonth() + 1).padStart(2, '0');
    const d = String(dt.getDate()).padStart(2, '0');

    return `${y}-${m}-${d}`;
}

/**
 * Formata YYYY-MM-DD como DD/MM/AAAA para exibição.
 */
export function formatIsoDateBr(isoDate) {
    const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(String(isoDate || '').trim());
    if (!match) return String(isoDate || '');

    return `${match[3]}/${match[2]}/${match[1]}`;
}

/**
 * Gera lista de parcelas a receber com número, vencimento (+30 dias cada) e valor.
 */
export function buildInstallmentSchedule(totalCents, count, firstDueDateIso) {
    const amounts = splitInstallmentsCents(totalCents, count);
    const baseDue = firstDueDateIso || defaultDueDateIso(30);

    return amounts.map((amountCents, index) => ({
        number: index + 1,
        total_installments: amounts.length,
        amount_cents: amountCents,
        due_date: addDaysIso(baseDue, index * 30),
    }));
}

/**
 * Rótulo curto para o parcelamento no cartão de crédito.
 */
export function formatCreditInstallmentHint(amountCents, count) {
    const safeCount = Math.min(MAX_INSTALLMENTS, Math.max(MIN_INSTALLMENTS, Math.round(Number(count) || 1)));
    const parts = splitInstallmentsCents(amountCents, safeCount);
    if (parts.length <= 1) {
        return safeCount === 1 ? 'À vista no crédito' : '';
    }

    const first = parts[0];
    const regular = parts[parts.length - 1];
    if (first === regular) {
        return `${parts.length}x de ${formatBrl(regular)}`;
    }

    return `${parts.length}x de ${formatBrl(regular)} (1ª ${formatBrl(first)})`;
}
