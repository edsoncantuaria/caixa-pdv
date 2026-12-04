@extends('layouts.app')

@section('title', 'Configurações · Point Of Sale')

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold tracking-tight">Configurações da loja e conta</h1>
        <p class="text-xs text-muted-foreground">Dados do recibo, chave Pix, equipe com PIN, segurança (TOTP), auditoria, backup e seus dados.</p>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        {{-- Dados da loja --}}
        @if($canManageStore)
        <section class="rounded-[12px] border border-border bg-card p-6 shadow-soft">
            <h2 class="text-base font-bold tracking-tight">Dados da loja e regras do caixa</h2>
            <form method="POST" action="{{ route('settings.store') }}" class="mt-4 space-y-3">
                @csrf
                @method('PUT')
                <div>
                    <label for="st_name" class="block text-sm font-semibold">Nome da loja</label>
                    <input id="st_name" name="name" value="{{ $store->name }}" required class="mt-1 h-11 w-full rounded-[8px] border border-input bg-background px-3 text-sm">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="st_doc" class="block text-sm font-semibold">CPF/CNPJ no recibo (opcional)</label>
                        <input id="st_doc" name="document" value="{{ $store->document }}" class="mt-1 h-11 w-full rounded-[8px] border border-input bg-background px-3 text-sm">
                    </div>
                    <div>
                        <label for="st_city" class="block text-sm font-semibold">Cidade (usada no Pix)</label>
                        <input id="st_city" name="city" value="{{ $store->city }}" required class="mt-1 h-11 w-full rounded-[8px] border border-input bg-background px-3 text-sm">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="st_pix" class="block text-sm font-semibold">Chave Pix</label>
                        <input id="st_pix" name="pix_key" value="{{ $store->pix_key }}" class="mt-1 h-11 w-full rounded-[8px] border border-input bg-background px-3 text-sm">
                    </div>
                    <div>
                        <label for="st_pix_name" class="block text-sm font-semibold">Nome recebedor Pix</label>
                        <input id="st_pix_name" name="pix_merchant_name" value="{{ $store->pix_merchant_name }}" class="mt-1 h-11 w-full rounded-[8px] border border-input bg-background px-3 text-sm">
                    </div>
                </div>
                <div>
                    <label for="st_footer" class="block text-sm font-semibold">Mensagem no rodapé do recibo</label>
                    <input id="st_footer" name="receipt_footer" value="{{ $store->receipt_footer }}" class="mt-1 h-11 w-full rounded-[8px] border border-input bg-background px-3 text-sm">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="st_mei_limit" class="block text-sm font-semibold">Teto anual MEI (R$)</label>
                        <input id="st_mei_limit" name="mei_annual_limit" value="{{ number_format($store->mei_annual_limit_cents / 100, 2, ',', '.') }}" class="mt-1 h-11 w-full rounded-[8px] border border-input bg-background px-3 text-sm font-bold">
                    </div>
                    <div>
                        <label for="st_w_limit" class="block text-sm font-semibold">Teto sangria operador caixa (R$)</label>
                        <input id="st_w_limit" name="cashier_withdrawal_limit" value="{{ number_format($store->cashier_withdrawal_limit_cents / 100, 2, ',', '.') }}" class="mt-1 h-11 w-full rounded-[8px] border border-input bg-background px-3 text-sm font-bold">
                    </div>
                </div>
                <label class="flex items-center gap-2 text-xs font-semibold">
                    <input type="checkbox" name="mei_enabled" value="1" @checked($store->mei_enabled)>
                    Mostrar acompanhamento de limite anual MEI nos relatórios
                </label>
                <label class="flex items-center gap-2 text-xs font-semibold">
                    <input type="checkbox" name="blind_close_enabled" value="1" @checked($store->blind_close_enabled)>
                    Ativar conferência cega no fechamento para operadores de caixa
                </label>
                <button type="submit" class="h-10 rounded-[8px] bg-primary px-5 text-sm font-semibold text-primary-foreground">Salvar configurações</button>
            </form>
        </section>
        @endif

        {{-- Equipe e PINs --}}
        <section class="rounded-[12px] border border-border bg-card p-6 shadow-soft space-y-4">
            <h2 class="text-base font-bold tracking-tight">Operadores e PINs</h2>
            <ul class="divide-y divide-border text-xs">
                @foreach($team as $member)
                    <li class="flex items-center justify-between py-2.5">
                        <div>
                            <div class="font-bold">{{ $member->name }} <span class="rounded-[999px] bg-muted px-2 py-0.5 text-[11px]">{{ $member->roleLabel() }}</span></div>
                            <div class="text-muted-foreground">{{ $member->email }} · {{ $member->is_active ? 'Ativo' : 'Desativado' }}</div>
                        </div>
                        @if($canManageStore && $member->id !== $user->id)
                            <form method="POST" action="{{ route('settings.team.toggle', $member) }}" @if($member->is_active) data-confirm="Desativar {{ $member->name }}?" data-confirm-text="A pessoa perde o acesso ao balcão até você ativar de novo. As vendas dela continuam no histórico." data-confirm-label="Desativar" data-confirm-tone="danger" @endif>
                                @csrf
                                <button type="submit" class="rounded-[8px] border border-input px-2.5 py-1 text-sm font-semibold hover:bg-muted">
                                    {{ $member->is_active ? 'Desativar' : 'Reativar' }}
                                </button>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>

            @if($canManageStore)
            <form method="POST" action="{{ route('settings.team.add') }}" class="space-y-2.5 border-t border-border pt-4">
                @csrf
                <h3 class="text-xs font-bold text-muted-foreground">Adicionar operador</h3>
                <div class="grid grid-cols-2 gap-2">
                    <input name="name" aria-label="Nome do operador" required placeholder="Nome" class="h-11 rounded-[8px] border border-input bg-background px-2.5 text-sm">
                    <input name="email" aria-label="E-mail do operador" type="email" required placeholder="E-mail" class="h-11 rounded-[8px] border border-input bg-background px-2.5 text-sm">
                </div>
                <div class="grid grid-cols-3 gap-2">
                    <select name="role" aria-label="Papel do operador" class="h-11 rounded-[8px] border border-input bg-background px-2 text-sm font-semibold">
                        <option value="cashier">Caixa</option>
                        <option value="manager">Gerente</option>
                    </select>
                    <input name="password" aria-label="Senha do operador" type="password" required placeholder="Senha (8+)" class="h-11 rounded-[8px] border border-input bg-background px-2.5 text-sm">
                    <input name="pin" aria-label="PIN do operador" required maxlength="6" placeholder="PIN 4-6" class="h-11 rounded-[8px] border border-input bg-background px-2.5 text-sm font-bold">
                </div>
                <button type="submit" class="h-9 rounded-[8px] border border-input bg-background px-4 text-sm font-semibold hover:bg-muted">Adicionar operador</button>
            </form>
            @endif
        </section>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        {{-- TOTP (2FA) --}}
        <section class="rounded-[12px] border border-border bg-card p-6 shadow-soft space-y-3">
            <h2 class="text-base font-bold tracking-tight">Segurança: verificação em duas etapas (TOTP)</h2>
            @if($user->totp_enabled_at)
                <p class="text-xs text-success font-semibold">Ativada em {{ $user->totp_enabled_at->timezone(config('pos.timezone'))->format('d/m/Y H:i') }}.</p>
                <form method="POST" action="{{ route('settings.totp.disable') }}" data-confirm="Desligar a verificação em duas etapas?" data-confirm-text="O login volta a pedir só e-mail e senha." data-confirm-label="Desligar" data-confirm-tone="danger">
                    @csrf @method('DELETE')
                    <button type="submit" class="h-9 rounded-[8px] border border-destructive/40 px-4 text-sm font-semibold text-destructive">Desativar TOTP</button>
                </form>
            @elseif($pendingTotpSecret)
                <p class="text-xs text-muted-foreground">Adicione esta chave no seu autenticador (Google Authenticator / Aegis / Bitwarden): <code class="font-bold text-foreground">{{ $pendingTotpSecret }}</code></p>
                <form method="POST" action="{{ route('settings.totp.confirm') }}" class="flex gap-2">
                    @csrf
                    <input name="totp_code" required maxlength="6" placeholder="Código 6 dígitos" class="h-11 w-40 rounded-[8px] border border-input bg-background px-3 text-center text-sm font-bold">
                    <button type="submit" class="h-10 rounded-[8px] bg-primary px-4 text-sm font-semibold text-primary-foreground">Confirmar e ativar</button>
                </form>
            @else
                <p class="text-xs text-muted-foreground">Proteja o login do dono/gerente exigindo um código de 6 dígitos.</p>
                <form method="POST" action="{{ route('settings.totp.start') }}">
                    @csrf
                    <button type="submit" class="h-9 rounded-[8px] border border-input bg-background px-4 text-sm font-semibold hover:bg-muted">Configurar TOTP</button>
                </form>
            @endif
        </section>

        {{-- Portabilidade, Backup e Exclusão --}}
        @if($canManageStore)
        <section class="rounded-[12px] border border-border bg-card p-6 shadow-soft space-y-4">
            <h2 class="text-base font-bold tracking-tight">Seus dados: exportar, backup e exclusão</h2>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('settings.export') }}" class="inline-flex h-11 items-center rounded-[8px] border border-input bg-background px-4 text-sm font-semibold hover:bg-muted">Exportar tudo (JSON)</a>
                <a href="{{ route('settings.backup') }}" class="inline-flex h-11 items-center rounded-[8px] border border-input bg-background px-4 text-sm font-semibold hover:bg-muted">Baixar backup SQLite</a>
            </div>
            <form method="POST" action="{{ route('settings.delete') }}" class="space-y-2 border-t border-border pt-4" data-confirm="Apagar a loja e todos os dados?" data-confirm-text="Vendas, produtos, equipe e caixas serão removidos de forma permanente. Baixe o backup antes se precisar." data-confirm-label="Apagar tudo" data-confirm-tone="danger">
                @csrf @method('DELETE')
                <div class="text-xs font-bold text-destructive">Apagar loja e todos os dados permanentemente</div>
                <div class="flex gap-2">
                    <input name="confirm_email" aria-label="Confirmar e-mail para apagar conta" type="email" required placeholder="Digite {{ $user->email }} para confirmar" class="h-11 flex-1 rounded-[8px] border border-input bg-background px-3 text-sm">
                    <button type="submit" class="h-9 rounded-[8px] bg-destructive px-4 text-sm font-semibold text-primary-foreground">Apagar conta</button>
                </div>
            </form>
        </section>
        @endif
    </div>

    {{-- Auditoria recente --}}
    @php
        use App\Domain\Support\Money;
        $auditLabels = [
            'auth.login' => 'Entrou no sistema', 'auth.registered' => 'Conta criada', 'auth.password_reset' => 'Senha redefinida',
            'auth.totp_enabled' => 'Verificação em duas etapas ligada', 'auth.totp_disabled' => 'Verificação em duas etapas desligada',
            'cash.opened' => 'Caixa aberto', 'cash.closed' => 'Caixa fechado', 'cash.supply' => 'Suprimento', 'cash.withdrawal' => 'Sangria',
            'sale.created' => 'Venda registrada', 'sale.cancelled' => 'Venda cancelada', 'drawer.kicked' => 'Gaveta aberta',
            'store.updated' => 'Dados da loja alterados', 'team.member_added' => 'Operador adicionado', 'team.member_toggled' => 'Operador ativado ou desativado',
            'api_token.created' => 'Token de API criado', 'api_token.revoked' => 'Token de API revogado', 'webhook.created' => 'Webhook criado',
        ];
        $auditKeys = [
            'code' => 'Turno', 'receipt_number' => 'Recibo', 'total_cents' => 'Total', 'amount_cents' => 'Valor', 'opening_float_cents' => 'Fundo',
            'expected_cash_cents' => 'Esperado', 'counted_cash_cents' => 'Contado', 'difference_cents' => 'Diferença', 'reason' => 'Motivo',
            'difference_reason' => 'Justificativa',
        ];
        $auditDetail = function ($meta) use ($auditKeys) {
            if (! $meta) { return '—'; }
            $parts = [];
            foreach ($auditKeys as $key => $label) {
                if (! array_key_exists($key, $meta) || $meta[$key] === null || $meta[$key] === '') { continue; }
                $parts[] = $label.': '.(str_ends_with($key, '_cents') ? Money::format((int) $meta[$key]) : $meta[$key]);
            }
            return $parts ? implode(' · ', $parts) : '—';
        };
    @endphp
    <section class="rounded-[16px] border border-border bg-card p-6 shadow-soft">
        <h2 class="text-base font-bold tracking-tight">Histórico de ações sensíveis</h2>
        <div class="mt-3 overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead>
                    <tr class="border-b border-border text-muted-foreground">
                        <th class="py-2 pr-3 font-bold">Data / Hora</th>
                        <th class="py-2 pr-3 font-bold">Ação</th>
                        <th class="py-2 pr-3 font-bold">Operador</th>
                        <th class="py-2 font-bold">Detalhes</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    @foreach($audits as $log)
                        <tr>
                            <td class="py-2 pr-3">{{ \Illuminate\Support\Carbon::parse($log->created_at)->timezone(config('pos.timezone'))->format('d/m/Y H:i:s') }}</td>
                            <td class="py-2 pr-3 font-bold">{{ $auditLabels[$log->action] ?? $log->action }}</td>
                            <td class="py-2 pr-3">{{ $log->user->name ?? 'Sistema' }}</td>
                            <td class="py-2 text-muted-foreground">{{ $auditDetail($log->metadata) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
