const BRL_LOCALE = 'pt-BR';
const CASH_BILLS_CENTS = [1000, 2000, 5000, 10000, 20000];
const MAX_QUICK_BILLS = 4;

export function formatBrl(cents) {
    const value = Number(cents || 0) / 100;

    return value.toLocaleString(BRL_LOCALE, { style: 'currency', currency: 'BRL' });
}

export function parsePaymentInputCents(raw) {
    const normalized = String(raw ?? '').replace(',', '.').trim();
    if (normalized === '') return null;

    return Math.round(parseFloat(normalized) * 100);
}

export function parseCashAmountCents(raw) {
    const normalized = String(raw ?? '').replace(/\./g, '').replace(',', '.');
    const value = parseFloat(normalized);

    return Number.isFinite(value) ? Math.round(value * 100) : 0;
}

export function calculateDiscountCents(subtotalCents, discountInput, discountMode) {
    const normalized = String(discountInput || '').replace(',', '.').trim();
    const amount = parseFloat(normalized);
    if (Number.isNaN(amount) || amount <= 0) return 0;

    if (discountMode === 'pct') {
        const cappedPercent = Math.min(amount, 100);

        return Math.min(subtotalCents, Math.round(subtotalCents * (cappedPercent / 100)));
    }

    return Math.min(subtotalCents, Math.round(amount * 100));
}

export function calculateSubtotalCents(cart) {
    return cart.reduce((sum, item) => sum + item.price_cents * item.qty, 0);
}

export function countCartItems(cart) {
    return cart.reduce((sum, item) => sum + item.qty, 0);
}

export function calculatePaidCents(payments) {
    return payments.reduce((sum, payment) => sum + payment.amount_cents, 0);
}

export function calculateTotalCents(subtotalCents, discountCents) {
    return Math.max(0, subtotalCents - discountCents);
}

export function calculateRemainingCents(totalCents, paidCents) {
    return Math.max(0, totalCents - paidCents);
}

export function calculateChangeCents(totalCents, paidCents) {
    return Math.max(0, paidCents - totalCents);
}

export function calculateDifferenceCents(expectedByMethod, countedByMethod, parseAmount) {
    return Object.keys(expectedByMethod).reduce(
        (sum, method) => sum + parseAmount(countedByMethod[method]) - expectedByMethod[method],
        0,
    );
}

export function sumCountedCents(countedByMethod, parseAmount) {
    return Object.keys(countedByMethod).reduce(
        (sum, method) => sum + parseAmount(countedByMethod[method]),
        0,
    );
}

export function sumBillsCents(bills, coinsInput) {
    let total = parseCashAmountCents(coinsInput);
    for (const [value, quantity] of Object.entries(bills)) {
        total += Number(value) * 100 * (parseInt(quantity, 10) || 0);
    }

    return total;
}

export function quickBillOptions(remainingCents, totalCents) {
    const target = remainingCents || totalCents;
    if (target <= 0) return [];

    const options = [target];
    for (const bill of CASH_BILLS_CENTS) {
        if (bill > target && options.length < MAX_QUICK_BILLS) options.push(bill);
    }

    return options;
}

export function applyKeypadKey(currentInput, key) {
    if (key === 'back') {
        return String(currentInput || '').slice(0, -1);
    }

    const digits = String(currentInput || '').replace(/\D/g, '') + key;
    const cents = parseInt(digits || '0', 10);

    return (cents / 100).toFixed(2).replace('.', ',');
}

/* ------------------------------------------------------------------
   Teclado "reais primeiro" (v4): os dígitos formam os REAIS e a
   vírgula abre os centavos — 5, 0 = R$ 50,00 (nunca R$ 5.000,00);
   5, 5, 0 = R$ 5,50; ⌫ apaga o último dígito. O estado do teclado é
   estruturado para a sugestão de troco ser substituível: com
   `fresh`, o primeiro dígito digitado recomeça o valor.
   ------------------------------------------------------------------ */
export function createKeypadPad() {
    return { int: '', frac: '', inFrac: false, fresh: false };
}

export function padToCents(pad) {
    const int = pad.int === '' ? 0 : parseInt(pad.int, 10);
    const frac = pad.inFrac ? parseInt((pad.frac + '00').slice(0, 2), 10) : 0;

    return int * 100 + frac;
}

export function centsToPad(cents, fresh = false) {
    const safe = Math.max(0, Math.round(Number(cents) || 0));
    const int = String(Math.floor(safe / 100));
    const frac = String(safe % 100).padStart(2, '0');

    return { int, frac, inFrac: safe % 100 !== 0, fresh };
}

export function applyPadKey(pad, key) {
    const next = { ...pad };

    // Primeiro toque depois de uma sugestão começa um valor novo (reais).
    if (key !== 'C' && key !== 'back' && next.fresh) {
        next.int = '';
        next.frac = '';
        next.inFrac = false;
        next.fresh = false;
    }

    if (key === 'C') {
        next.int = '';
        next.frac = '';
        next.inFrac = false;
        next.fresh = false;
    } else if (key === 'back') {
        if (next.inFrac && next.frac !== '') {
            next.frac = next.frac.slice(0, -1);
        } else if (next.inFrac) {
            next.inFrac = false;
        } else {
            next.int = next.int.slice(0, -1);
        }
        next.fresh = false;
    } else if (key === ',') {
        next.inFrac = true;
        next.fresh = false;
    } else if (next.inFrac) {
        if (next.frac.length < 2) next.frac += key;
    } else if (next.int.length < 7) {
        next.int = (next.int + key).replace(/^0+(?=\d)/, '');
    }

    return next;
}

export function formatPadCents(cents) {
    return (Math.max(0, Math.round(Number(cents) || 0)) / 100).toLocaleString('pt-BR', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
}

/* Pagamentos finais da venda: a linha de dinheiro registra o que foi
   RECEBIDO (o troco vira paid − total no servidor); as outras linhas
   registram a parte que cada método cobre. Nunca redistribui. */
export function buildSalePayments(rows, receivedCents) {
    return rows.map((row) => {
        const entry = {
            method: row.method,
            amount_cents: row.method === 'cash' ? Math.max(0, Math.round(Number(receivedCents) || 0)) : row.amount_cents,
        };
        if (row.method === 'credit') {
            entry.installments = Math.min(12, Math.max(1, Number(row.installments) || 1));
        }
        return entry;
    });
}

export function calculateCashChangeCents(cashRow, receivedCents) {
    if (!cashRow) return 0;

    return Math.max(0, Math.round(Number(receivedCents) || 0) - cashRow.amount_cents);
}
