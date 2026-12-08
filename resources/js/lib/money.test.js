import { describe, expect, it } from 'vitest';
import {
    applyKeypadKey,
    applyPadKey,
    buildSalePayments,
    calculateCashChangeCents,
    calculateChangeCents,
    calculateDifferenceCents,
    calculateDiscountCents,
    calculatePaidCents,
    calculateRemainingCents,
    calculateSubtotalCents,
    calculateTotalCents,
    centsToPad,
    countCartItems,
    createKeypadPad,
    formatBrl,
    formatPadCents,
    padToCents,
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

describe('teclado reais primeiro (pad)', () => {
    it('5 e 0 formam R$ 50,00 — nunca R$ 5.000,00', () => {
        let pad = createKeypadPad();
        pad = applyPadKey(pad, '5');
        pad = applyPadKey(pad, '0');
        expect(padToCents(pad)).toBe(5000);
        expect(formatPadCents(padToCents(pad))).toBe('50,00');
    });

    it('vírgula abre os centavos: 5, 5, 0 = R$ 5,50', () => {
        let pad = createKeypadPad();
        pad = applyPadKey(pad, '5');
        pad = applyPadKey(pad, ',');
        pad = applyPadKey(pad, '5');
        pad = applyPadKey(pad, '0');
        expect(padToCents(pad)).toBe(550);
    });

    it('centavos aceitam no máximo 2 dígitos', () => {
        let pad = createKeypadPad();
        pad = applyPadKey(pad, '1');
        pad = applyPadKey(pad, ',');
        pad = applyPadKey(pad, '2');
        pad = applyPadKey(pad, '3');
        pad = applyPadKey(pad, '4');
        expect(padToCents(pad)).toBe(123);
    });

    it('⌫ apaga o último dígito', () => {
        let pad = centsToPad(1234);
        pad = applyPadKey(pad, 'back');
        expect(padToCents(pad)).toBe(1230);

        pad = applyPadKey(pad, 'back'); // zera os centavos
        pad = applyPadKey(pad, 'back'); // sai do modo centavos
        expect(padToCents(pad)).toBe(1200);

        pad = applyPadKey(pad, 'back'); // 12 → 1
        expect(padToCents(pad)).toBe(100);

        pad = applyPadKey(pad, 'back'); // vazio
        expect(padToCents(pad)).toBe(0);
    });

    it('C limpa e zeros à esquerda não acumulam', () => {
        let pad = centsToPad(650, true);
        pad = applyPadKey(pad, 'C');
        expect(padToCents(pad)).toBe(0);

        pad = applyPadKey(pad, '0');
        pad = applyPadKey(pad, '5');
        expect(padToCents(pad)).toBe(500); // 0 e 5 formam R$ 5,00
    });

    it('a sugestão é substituível: o primeiro dígito recomeça o valor', () => {
        let pad = centsToPad(650, true); // linha de dinheiro nasce com o que falta
        pad = applyPadKey(pad, '5');
        expect(padToCents(pad)).toBe(500);
        pad = applyPadKey(pad, '0');
        expect(padToCents(pad)).toBe(5000);
    });
});

describe('pagamentos da venda (linhas + recebido)', () => {
    it('a linha de dinheiro registra o recebido; as outras registram a parte', () => {
        const rows = [
            { method: 'pix', label: 'Pix', amount_cents: 1000 },
            { method: 'cash', label: 'Dinheiro', amount_cents: 650 },
        ];
        expect(buildSalePayments(rows, 5000)).toEqual([
            { method: 'pix', amount_cents: 1000 },
            { method: 'cash', amount_cents: 5000 },
        ]);
    });

    it('troco = recebido − valor da linha de dinheiro, nunca negativo', () => {
        const cashRow = { method: 'cash', label: 'Dinheiro', amount_cents: 650 };
        expect(calculateCashChangeCents(cashRow, 5000)).toBe(4350);
        expect(calculateCashChangeCents(cashRow, 650)).toBe(0);
        expect(calculateCashChangeCents(cashRow, 100)).toBe(0);
        expect(calculateCashChangeCents(null, 5000)).toBe(0);
    });
});
