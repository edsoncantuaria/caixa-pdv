<?php

namespace App\Domain\Sales;

use App\Domain\Exceptions\DomainException;
use Illuminate\Support\Carbon;

final class InstallmentPlan
{
    public const MIN_INSTALLMENTS = 1;

    public const MAX_INSTALLMENTS = 12;

    /**
     * Divide um valor em centavos em N parcelas.
     * Qualquer resto da divisão inteira vai para a primeira parcela.
     *
     * @return array<int, int>
     */
    public static function split(int $totalCents, int $count): array
    {
        if ($totalCents <= 0) {
            throw new DomainException('O valor para parcelamento deve ser maior que zero.');
        }
        if ($count < self::MIN_INSTALLMENTS || $count > self::MAX_INSTALLMENTS) {
            throw new DomainException('O número de parcelas deve ficar entre 1x e 12x.');
        }

        $base = intdiv($totalCents, $count);
        $remainder = $totalCents % $count;

        if ($base === 0 && $count > 1) {
            throw new DomainException('O valor é pequeno demais para dividir nessa quantidade de parcelas.');
        }

        $amounts = [];
        for ($i = 0; $i < $count; $i++) {
            $amounts[] = $base + ($i === 0 ? $remainder : 0);
        }

        return $amounts;
    }

    /**
     * Gera parcelas com número, vencimento (+30 dias por parcela) e valor.
     *
     * @return array<int, array{number:int, total_installments:int, amount_cents:int, due_date:string}>
     */
    public static function buildSchedule(int $totalCents, int $count, Carbon $firstDueDate): array
    {
        $amounts = self::split($totalCents, $count);
        $schedule = [];

        foreach ($amounts as $index => $amount) {
            $due = $firstDueDate->copy()->addDays($index * 30);
            $schedule[] = [
                'number' => $index + 1,
                'total_installments' => $count,
                'amount_cents' => $amount,
                'due_date' => $due->format('Y-m-d'),
            ];
        }

        return $schedule;
    }
}
