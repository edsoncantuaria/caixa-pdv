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
