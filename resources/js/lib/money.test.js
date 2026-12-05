import { describe, expect, it } from 'vitest';
import {
    applyKeypadKey,
    calculateChangeCents,
    calculateDifferenceCents,
    calculateDiscountCents,
    calculatePaidCents,
    calculateRemainingCents,
    calculateSubtotalCents,
    calculateTotalCents,
    countCartItems,
    formatBrl,
    parseCashAmountCents,
    parsePaymentInputCents,
    quickBillOptions,
    sumBillsCents,
    sumCountedCents,
} from './money';

describe('formatBrl', () => {
    it('formats cents as Brazilian currency', () => {
        expect(formatBrl(0)).toBe('R$\u00a00,00');
        expect(formatBrl(1234)).toBe('R$\u00a012,34');
    });

    it('treats empty values as zero', () => {
        expect(formatBrl(null)).toBe('R$\u00a00,00');
        expect(formatBrl(undefined)).toBe('R$\u00a00,00');
    });
});

describe('parsePaymentInputCents', () => {
    it('parses comma decimal input into cents', () => {
        expect(parsePaymentInputCents('12,34')).toBe(1234);
        expect(parsePaymentInputCents('0,05')).toBe(5);
    });

    it('returns null for empty input and NaN for invalid input', () => {
        expect(parsePaymentInputCents('')).toBeNull();
        expect(parsePaymentInputCents(null)).toBeNull();
        expect(parsePaymentInputCents('abc')).toBeNaN();
    });
});

describe('parseCashAmountCents', () => {
    it('parses pt-BR amounts with thousands separator', () => {
        expect(parseCashAmountCents('1.234,56')).toBe(123456);
        expect(parseCashAmountCents('12,34')).toBe(1234);
    });

    it('returns zero for empty or invalid input', () => {
        expect(parseCashAmountCents('')).toBe(0);
        expect(parseCashAmountCents('abc')).toBe(0);
    });
});

describe('calculateDiscountCents', () => {
    it('returns zero for invalid or empty discount', () => {
        expect(calculateDiscountCents(1000, '', 'brl')).toBe(0);
        expect(calculateDiscountCents(1000, 'x', 'brl')).toBe(0);
        expect(calculateDiscountCents(1000, '-1', 'brl')).toBe(0);
    });

    it('caps absolute discount to subtotal', () => {
        expect(calculateDiscountCents(1000, '5,00', 'brl')).toBe(500);
        expect(calculateDiscountCents(1000, '50,00', 'brl')).toBe(1000);
    });

    it('calculates percentage discount capped at 100%', () => {
        expect(calculateDiscountCents(2000, '10', 'pct')).toBe(200);
        expect(calculateDiscountCents(2000, '150', 'pct')).toBe(2000);
    });
});

describe('cart totals', () => {
    const cart = [
        { price_cents: 1000, qty: 2 },
        { price_cents: 250, qty: 3 },
    ];

    it('sums quantities and subtotal in cents', () => {
        expect(countCartItems(cart)).toBe(5);
        expect(calculateSubtotalCents(cart)).toBe(2750);
    });

    it('never returns a negative total', () => {
        expect(calculateTotalCents(2750, 500)).toBe(2250);
        expect(calculateTotalCents(500, 800)).toBe(0);
    });
});

describe('payment totals', () => {
    const payments = [{ amount_cents: 1000 }, { amount_cents: 250 }];

    it('sums paid and calculates remaining and change without negatives', () => {
        expect(calculatePaidCents(payments)).toBe(1250);
        expect(calculateRemainingCents(2000, 1250)).toBe(750);
        expect(calculateRemainingCents(2000, 2500)).toBe(0);
        expect(calculateChangeCents(2000, 2500)).toBe(500);
        expect(calculateChangeCents(2000, 1250)).toBe(0);
    });
});

describe('cash closing totals', () => {
    it('calculates the difference between counted and expected by method', () => {
        const expected = { cash: 6800, pix: 1000 };
        const counted = { cash: '65,00', pix: '10,00' };

        expect(calculateDifferenceCents(expected, counted, parseCashAmountCents)).toBe(-300);
        expect(sumCountedCents(counted, parseCashAmountCents)).toBe(7500);
    });

    it('sums bills and coins into cents', () => {
        expect(sumBillsCents({ 100: 2, 50: 1 }, '10,50')).toBe(26050);
        expect(sumBillsCents({}, '')).toBe(0);
    });
});

describe('quickBillOptions', () => {
    it('offers the exact amount followed by larger bills', () => {
        expect(quickBillOptions(555, 555)).toEqual([555, 1000, 2000, 5000]);
    });

    it('returns nothing when there is nothing to pay', () => {
        expect(quickBillOptions(0, 0)).toEqual([]);
    });
});

describe('applyKeypadKey', () => {
    it('builds a decimal string from typed digits', () => {
        expect(applyKeypadKey('', '1')).toBe('0,01');
        expect(applyKeypadKey('0,01', '2')).toBe('0,12');
        expect(applyKeypadKey('1,23', '00')).toBe('123,00');
    });

    it('removes the last digit on backspace', () => {
        expect(applyKeypadKey('12,34', 'back')).toBe('12,3');
        expect(applyKeypadKey('', 'back')).toBe('');
    });
});
