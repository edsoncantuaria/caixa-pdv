import { describe, expect, it } from 'vitest';
import {
    addDaysIso,
    buildInstallmentSchedule,
    defaultDueDateIso,
    formatCreditInstallmentHint,
    formatIsoDateBr,
    splitInstallmentsCents,
} from './installments';

describe('installments', () => {
    it('divide igualmente quando não há resto', () => {
        expect(splitInstallmentsCents(3000, 3)).toEqual([1000, 1000, 1000]);
    });

    it('coloca o resto de centavos na primeira parcela', () => {
        expect(splitInstallmentsCents(10000, 3)).toEqual([3334, 3333, 3333]);
        expect(splitInstallmentsCents(9999, 6)).toEqual([1669, 1666, 1666, 1666, 1666, 1666]);
    });

    it('respeita o limite de 1x a 12x', () => {
        expect(splitInstallmentsCents(12000, 15)).toHaveLength(12);
        expect(splitInstallmentsCents(12000, 0)).toEqual([12000]);
    });

    it('monta cronograma de parcelas a cada 30 dias', () => {
        const schedule = buildInstallmentSchedule(10000, 3, '2026-06-10');
        expect(schedule).toEqual([
            { number: 1, total_installments: 3, amount_cents: 3334, due_date: '2026-06-10' },
            { number: 2, total_installments: 3, amount_cents: 3333, due_date: '2026-07-10' },
            { number: 3, total_installments: 3, amount_cents: 3333, due_date: '2026-08-09' },
        ]);
    });

    it('formata data padrão +30 dias e exibição pt-BR', () => {
        expect(defaultDueDateIso(30, new Date(2026, 5, 1))).toBe('2026-07-01');
        expect(addDaysIso('2026-06-10', 30)).toBe('2026-07-10');
        expect(formatIsoDateBr('2026-07-10')).toBe('10/07/2026');
    });

    it('formata o resumo de crédito parcelado', () => {
        expect(formatCreditInstallmentHint(9000, 3)).toContain('3x de R$');
        expect(formatCreditInstallmentHint(10000, 3)).toContain('33,34');
        expect(formatCreditInstallmentHint(5000, 1)).toBe('À vista no crédito');
    });
});
