<?php

namespace App\Domain\Sales;

use App\Domain\Audit\AuditService;
use App\Domain\Exceptions\DomainException;
use App\Models\Sale;
use App\Models\SaleInstallment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SaleWriteOffService
{
    public function __construct(private readonly AuditService $audit) {}

    /**
     * Encerra como perda o saldo de uma venda parcial que já não pode ser cancelada
     * (houve parcela baixada ou o caixa da venda fechou).
     * Não movimenta caixa: o que foi recebido continua onde está.
     */
    public function writeOff(Sale $sale, User $user, string $reason, ?string $ip = null): Sale
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw new DomainException('Informe o motivo da perda.');
        }

        return DB::transaction(function () use ($sale, $user, $reason, $ip): Sale {
            /** @var Sale $locked */
            $locked = Sale::query()->whereKey($sale->id)->lockForUpdate()->with(['receivables', 'cashRegister'])->firstOrFail();

            if (! $locked->canBeWrittenOff()) {
                throw new DomainException('Só vai para perda uma venda parcial que não pode mais ser cancelada (parcela já baixada ou caixa da venda fechado).');
            }

            $pending = $locked->receivables->where('status', SaleInstallment::STATUS_PENDING);
            $lostCents = (int) $pending->sum('amount_cents');

            SaleInstallment::query()
                ->whereKey($pending->modelKeys())
                ->update(['status' => SaleInstallment::STATUS_WRITTEN_OFF]);

            $locked->update([
                'status' => Sale::STATUS_WRITTEN_OFF,
                'balance_cents' => 0,
                'written_off_cents' => $lostCents,
                'written_off_at' => now(),
                'written_off_by' => $user->id,
                'write_off_reason' => $reason,
            ]);

            $this->audit->log(
                $locked->store_id,
                $user,
                'sale.written_off',
                'sale',
                $locked->id,
                [
                    'receipt_number' => $locked->receipt_number,
                    'written_off_cents' => $lostCents,
                    'installments' => $pending->map(fn (SaleInstallment $i) => $i->label())->values()->all(),
                    'reason' => $reason,
                ],
                $ip,
            );

            return $locked->fresh(['receivables']);
        });
    }
}
