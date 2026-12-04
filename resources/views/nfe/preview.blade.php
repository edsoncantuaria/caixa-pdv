@extends('layouts.app')

@section('title', 'Prévia da NF-e · Point Of Sale')

@section('content')
@php
    use App\Domain\Support\Money;
    $errorsList = $report['errors'] ?? [];
    $warningsList = $report['warnings'] ?? [];
    $hasErrors = ! empty($errorsList);
@endphp
<div
    x-data="{
        countSelected() {
            let count = 0;
            this.$root.querySelectorAll('[data-nfe-action]').forEach((el) => { if (el.value !== 'ignore') count++; });
            return count;
        },
        async confirmApply() {
            const count = this.countSelected();
            if (count === 0) {
                window.dispatchEvent(new CustomEvent('pos-toast', { detail: 'Selecione ao menos um item para dar entrada no estoque.' }));
                return;
            }
            const label = count === 1 ? '1 item selecionado' : count + ' itens selecionados';
            const ok = await window.posConfirm({
                title: 'Dar entrada no estoque',
                text: label + '. O estoque dos produtos será alterado e a movimentação ficará registrada. Deseja continuar?',
                confirmLabel: 'Dar entrada',
                cancelLabel: 'Voltar',
                tone: 'primary',
            });
            if (ok) this.$refs.applyForm.submit();
        },
        copyKey() {
            const key = this.$refs.accessKeyValue?.value || '';
            if (!key) return;
            navigator.clipboard?.writeText(key).then(() => {
                window.dispatchEvent(new CustomEvent('pos-toast', { detail: 'Chave de acesso copiada.' }));
            }).catch(() => {
                window.dispatchEvent(new CustomEvent('pos-toast', { detail: 'Não foi possível copiar a chave. Copie manualmente.' }));
            });
        }
    }"
    class="space-y-5"
>
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <p class="text-sm font-semibold text-muted-foreground"><a href="{{ route('products.index') }}" class="hover:underline">Estoque</a> / <a href="{{ route('nfe.create') }}" class="hover:underline">Entrada por NF-e</a> / Prévia</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight">Conferir nota antes da entrada</h1>
            <p class="mt-1 text-sm text-muted-foreground">Confira os dados da nota e o vínculo de cada item. Nada será alterado no estoque até você confirmar.</p>
        </div>
        <a href="{{ route('nfe.create') }}" class="inline-flex h-10 items-center rounded-[8px] border border-input bg-card px-4 text-sm font-semibold hover:bg-muted">Enviar outro XML</a>
    </div>

    @if($alreadyImported)
        <div class="rounded-[12px] border border-warning/40 bg-warning/10 px-4 py-3 text-sm text-foreground" role="alert">
            <p class="font-semibold">Esta NF-e já foi importada nesta loja.</p>
            <p class="mt-1 text-muted-foreground">Importada em {{ $alreadyImported->imported_at?->format('d/m/Y H:i') }} (nota {{ $alreadyImported->number }}{{ $alreadyImported->series ? '/série '.$alreadyImported->series : '' }}). A importação repetida está bloqueada.</p>
        </div>
    @endif

    @if($hasErrors || ! empty($warningsList))
        <section class="space-y-2" aria-label="Validação da nota" aria-live="polite">
            @foreach($errorsList as $error)
                <div class="rounded-[12px] border border-destructive/30 bg-destructive/10 px-4 py-3 text-sm text-destructive" role="alert">
                    <span class="font-semibold">Erro:</span> {{ $error }}
                </div>
            @endforeach
            @foreach($warningsList as $warning)
                <div class="rounded-[12px] border border-warning/40 bg-warning/10 px-4 py-3 text-sm text-foreground" role="status">
                    <span class="font-semibold">Aviso:</span> {{ $warning }}
                </div>
            @endforeach
        </section>
    @endif

    <section class="rounded-[12px] border border-border bg-card p-5 shadow-soft sm:p-6">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-muted-foreground">{{ $nfe->modelLabel() }} · Natureza</p>
                <h2 class="mt-1 text-lg font-bold tracking-tight">{{ $nfe->nature ?: 'Entrada de mercadoria' }}</h2>
                <p class="mt-1 text-sm text-muted-foreground">
                    Número <span class="font-semibold text-foreground">{{ $nfe->number }}</span>
                    @if($nfe->series) · Série <span class="font-semibold text-foreground">{{ $nfe->series }}</span>@endif
                    @if($nfe->issuedAt) · Emissão <span class="font-semibold text-foreground">{{ \Illuminate\Support\Carbon::parse($nfe->issuedAt)->format('d/m/Y H:i') }}</span>@endif
                </p>
            </div>
            <div class="text-left sm:text-right">
                <p class="text-xs font-semibold uppercase tracking-wide text-muted-foreground">Total da nota</p>
                <p class="mt-1 text-2xl font-bold tracking-tight tabular-nums">{{ Money::format($nfe->totals->totalCents) }}</p>
            </div>
        </div>

        <div class="mt-5 grid gap-4 border-t border-border pt-4 sm:grid-cols-2">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-muted-foreground">Emitente (fornecedor)</p>
                <p class="mt-1 font-semibold">{{ $nfe->issuer->name }}</p>
                @if($nfe->issuer->tradeName)<p class="text-sm text-muted-foreground">{{ $nfe->issuer->tradeName }}</p>@endif
                <p class="mt-1 text-sm text-muted-foreground">
                    {{ $nfe->issuer->documentFormatted() ?: 'Documento não informado' }}
                    @if($nfe->issuer->stateRegistration) · IE {{ $nfe->issuer->stateRegistration }}@endif
                </p>
                @if($nfe->issuer->address)<p class="mt-1 text-xs text-muted-foreground">{{ $nfe->issuer->address }}</p>@endif
            </div>
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-muted-foreground">Destinatário</p>
                @if($nfe->recipient)
                    <p class="mt-1 font-semibold">{{ $nfe->recipient->name }}</p>
                    <p class="mt-1 text-sm text-muted-foreground">{{ $nfe->recipient->documentFormatted() ?: 'Documento não informado' }}</p>
                @else
                    <p class="mt-1 text-sm text-muted-foreground">Destinatário não informado na nota.</p>
                @endif
            </div>
        </div>

        <div class="mt-4 border-t border-border pt-4">
            <label for="access_key_display" class="text-xs font-semibold uppercase tracking-wide text-muted-foreground">Chave de acesso</label>
            <div class="mt-1 flex flex-wrap items-center gap-2">
                <input id="access_key_display" x-ref="accessKeyValue" type="text" readonly value="{{ $nfe->accessKeyFormatted() }}" class="h-10 min-w-0 flex-1 rounded-[8px] border border-input bg-muted/40 px-3 font-mono text-xs tracking-wide text-foreground sm:text-sm">
                <button type="button" @click="copyKey()" class="inline-flex h-10 items-center rounded-[8px] border border-input bg-card px-4 text-sm font-semibold hover:bg-muted">Copiar chave</button>
            </div>
        </div>

        <div class="mt-4 grid grid-cols-2 gap-3 border-t border-border pt-4 text-sm sm:grid-cols-4">
            <div><div class="text-xs text-muted-foreground">Produtos</div><div class="font-semibold tabular-nums">{{ Money::format($nfe->totals->productsCents) }}</div></div>
            <div><div class="text-xs text-muted-foreground">Desconto</div><div class="font-semibold tabular-nums">{{ Money::format($nfe->totals->discountCents) }}</div></div>
            <div><div class="text-xs text-muted-foreground">Frete</div><div class="font-semibold tabular-nums">{{ Money::format($nfe->totals->freightCents) }}</div></div>
            <div><div class="text-xs text-muted-foreground">Impostos (ICMS/ST/IPI)</div><div class="font-semibold tabular-nums">{{ Money::format($nfe->totals->icmsCents + $nfe->totals->stCents + $nfe->totals->ipiCents) }}</div></div>
        </div>
    </section>

    <form method="POST" action="{{ route('nfe.apply') }}" x-ref="applyForm">
        @csrf
        <section class="overflow-hidden rounded-[12px] border border-border bg-card shadow-soft">
            <div class="border-b border-border px-5 py-4">
                <h2 class="text-base font-bold tracking-tight">Itens da nota</h2>
                <p class="mt-1 text-sm text-muted-foreground">Para cada item, escolha se deve somar ao estoque de um produto existente, criar um produto novo ou ser ignorado.</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[980px] text-left text-sm">
                    <thead>
                        <tr class="border-b border-border bg-muted/50 text-xs text-muted-foreground">
                            <th class="px-4 py-3 font-semibold">Item da nota</th>
                            <th class="px-4 py-3 font-semibold">Vínculo / ação</th>
                            <th class="px-4 py-3 font-semibold">Qtd.</th>
                            <th class="px-4 py-3 font-semibold">Custo unit.</th>
                            <th class="px-4 py-3 font-semibold">Novo produto (venda / categoria)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-border">
                        @foreach($items as $row)
                            @php
                                /** @var \App\Domain\Nfe\NfeItem $item */
                                $item = $row['item'];
                                $match = $row['match'];
                                $index = $row['index'];
                                $defaultAction = $match['product'] ? 'existing' : 'create';
                                $matchedProduct = $match['product'];
                                $qtyDefault = $item->quantityAsInt();
                                $costDefault = number_format($item->netUnitCostCents() / 100, 2, ',', '');
                            @endphp
                            <tr x-data="{ action: '{{ $defaultAction }}' }" class="align-top">
                                <td class="px-4 py-4">
                                    <div class="font-semibold">{{ $item->name }}</div>
                                    <div class="mt-1 space-y-0.5 text-xs text-muted-foreground">
                                        <div>Código: <span class="font-mono">{{ $item->code ?: '—' }}</span>@if($item->barcode) · EAN: <span class="font-mono">{{ $item->barcode }}</span>@endif</div>
                                        <div>Qtd. na nota: <span class="font-semibold text-foreground tabular-nums">{{ rtrim(rtrim(number_format($item->quantity, 4, ',', '.'), '0'), ',') }} {{ $item->unit }}</span> · Unit.: {{ Money::format($item->unitPriceCents) }}@if($item->discountCents > 0) · Desc.: {{ Money::format($item->discountCents) }}@endif</div>
                                        @if($item->ncm)<div>NCM {{ $item->ncm }}@if($item->cfop) · CFOP {{ $item->cfop }}@endif</div>@endif
                                    </div>
                                </td>
                                <td class="px-4 py-4">
                                    <div class="space-y-2">
                                        <div>
                                            <label for="action_{{ $index }}" class="block text-xs font-semibold text-muted-foreground">Ação</label>
                                            <select id="action_{{ $index }}" name="items[{{ $index }}][action]" x-model="action" data-nfe-action class="mt-1 h-10 w-full rounded-[8px] border border-input bg-background px-3 text-sm">
                                                <option value="existing">Somar ao produto existente</option>
                                                <option value="create">Criar produto novo</option>
                                                <option value="ignore">Ignorar este item</option>
                                            </select>
                                        </div>

                                        <div x-show="action === 'existing'">
                                            <label for="product_{{ $index }}" class="block text-xs font-semibold text-muted-foreground">Produto no estoque</label>
                                            <select id="product_{{ $index }}" name="items[{{ $index }}][product_id]" class="mt-1 h-10 w-full rounded-[8px] border border-input bg-background px-3 text-sm">
                                                <option value="">Selecione um produto</option>
                                                @foreach($products as $product)
                                                    <option value="{{ $product->id }}" @selected($matchedProduct && $matchedProduct->id === $product->id)>
                                                        {{ $product->displayName() }} (estoque: {{ $product->stock_qty }})
                                                    </option>
                                                @endforeach
                                            </select>
                                            <p class="mt-1 text-xs text-muted-foreground">
                                                Vínculo sugerido:
                                                @if($matchedProduct)
                                                    <span class="font-semibold text-foreground">{{ $match['label'] }}</span> — {{ $matchedProduct->displayName() }}
                                                @else
                                                    <span class="font-semibold text-foreground">nenhum</span> (nenhum código/nome correspondente)
                                                @endif
                                            </p>
                                        </div>

                                        <div x-show="action === 'create'" class="rounded-[8px] bg-muted/40 px-3 py-2 text-xs text-muted-foreground">
                                            Será criado um novo produto com o nome e o código da nota.
                                            @if($matchedProduct)
                                                <span class="block mt-1">Existe um produto parecido: {{ $matchedProduct->displayName() }} (vínculo por {{ strtolower($match['label']) }}). Se for o mesmo item, prefira "Somar ao produto existente".</span>
                                            @endif
                                        </div>

                                        <div x-show="action === 'ignore'" class="text-xs text-muted-foreground">
                                            Este item não vai alterar o estoque.
                                        </div>
                                    </div>
                                </td>
                                <td class="px-4 py-4">
                                    <label for="qty_{{ $index }}" class="sr-only">Quantidade para entrada do item {{ $item->line }}</label>
                                    <input id="qty_{{ $index }}" name="items[{{ $index }}][qty]" type="number" min="0" step="1" value="{{ old("items.$index.qty", $qtyDefault) }}" class="h-10 w-24 rounded-[8px] border border-input bg-background px-3 text-sm font-semibold tabular-nums">
                                    @if($item->quantityIsFractional())
                                        <p class="mt-1 text-xs text-warning">Fracionado na nota; ajuste para inteiro.</p>
                                    @endif
                                </td>
                                <td class="px-4 py-4">
                                    <label for="cost_{{ $index }}" class="sr-only">Custo unitário do item {{ $item->line }}</label>
                                    <input id="cost_{{ $index }}" name="items[{{ $index }}][cost_price]" type="text" inputmode="decimal" value="{{ old("items.$index.cost_price", $costDefault) }}" class="h-10 w-28 rounded-[8px] border border-input bg-background px-3 text-sm tabular-nums" placeholder="0,00">
                                    <p class="mt-1 text-xs text-muted-foreground">R$ por unidade</p>
                                </td>
                                <td class="px-4 py-4">
                                    <div x-show="action === 'create'" class="space-y-2">
                                        <div>
                                            <label for="sell_{{ $index }}" class="block text-xs font-semibold text-muted-foreground">Preço de venda (obrigatório)</label>
                                            <input id="sell_{{ $index }}" name="items[{{ $index }}][sell_price]" type="text" inputmode="decimal" value="{{ old("items.$index.sell_price") }}" class="mt-1 h-10 w-full rounded-[8px] border border-input bg-background px-3 text-sm tabular-nums" placeholder="0,00" :required="action === 'create'">
                                        </div>
                                        <div>
                                            <label for="cat_{{ $index }}" class="block text-xs font-semibold text-muted-foreground">Categoria (opcional)</label>
                                            <input id="cat_{{ $index }}" name="items[{{ $index }}][category_name]" type="text" value="{{ old("items.$index.category_name") }}" list="nfe-categories" maxlength="80" class="mt-1 h-10 w-full rounded-[8px] border border-input bg-background px-3 text-sm" placeholder="Ex.: Bebidas">
                                        </div>
                                    </div>
                                    <div x-show="action !== 'create'" class="text-xs text-muted-foreground">Usado apenas ao criar produto novo.</div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <datalist id="nfe-categories">
                @foreach($categories as $category)
                    <option value="{{ $category->name }}"></option>
                @endforeach
            </datalist>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-border px-5 py-4">
                <p class="text-sm text-muted-foreground">Revise as quantidades e os preços antes de confirmar. A entrada não consulta a SEFAZ e não valida assinatura digital.</p>
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('nfe.create') }}" class="inline-flex h-11 items-center rounded-[8px] border border-input bg-card px-5 text-sm font-semibold hover:bg-muted">Cancelar</a>
                    @if(! $hasErrors && ! $alreadyImported)
                        <button type="button" @click="confirmApply()" class="inline-flex h-11 items-center rounded-[8px] bg-primary px-5 text-sm font-semibold text-primary-foreground transition-[filter] hover:brightness-95">Dar entrada selecionados</button>
                    @endif
                </div>
            </div>
        </section>
    </form>
</div>
@endsection
