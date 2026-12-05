{{-- 06 Conecta --}}
<section id="conecta" data-tape-section class="scroll-mt-4 px-5 py-20 lg:px-10" aria-labelledby="h-conecta">
    <div class="grid gap-10 xl:grid-cols-2">
        <div>
            <p class="font-mono text-xs text-muted-foreground"><span class="text-primary-text">06</span> · {{ __('landing.nav.conecta') }}</p>
            <h2 id="h-conecta" class="mt-3 text-3xl leading-tight font-bold tracking-tight sm:text-4xl">{{ __('landing.conecta.title') }}</h2>
            <p class="mt-4 text-base leading-relaxed text-muted-foreground">{{ __('landing.conecta.text') }}</p>
            <dl class="mt-8 divide-y divide-border border-y border-border text-sm">
                @foreach(__('landing.conecta.rows') as $r)
                    <div class="grid gap-1 py-3 sm:grid-cols-[120px_1fr] sm:gap-4">
                        <dt class="font-semibold">{{ $r['k'] }}</dt>
                        <dd class="text-muted-foreground">{{ $r['v'] }}</dd>
                    </div>
                @endforeach
            </dl>
            <div class="mt-6 flex flex-wrap gap-3">
                <a href="{{ route('api.docs') }}" class="inline-flex h-11 items-center rounded-[8px] bg-foreground px-5 text-sm font-semibold text-background hover:opacity-90">{{ __('landing.conecta.docs') }}</a>
                <a href="{{ route('api.v1.openapi') }}" class="inline-flex h-11 items-center rounded-[8px] border border-input px-4 font-mono text-sm font-semibold hover:bg-muted">openapi.json</a>
            </div>
        </div>

        <div class="min-w-0 self-start overflow-hidden rounded-[12px] bg-rail text-rail-foreground shadow-soft">
            <div class="flex items-center justify-between gap-3 border-b border-rail-border px-4 py-2.5 font-mono text-xs text-rail-muted">
                <span>POST /api/v1/sales</span><span>application/json</span>
            </div>
            <pre class="overflow-x-auto p-5 font-mono text-[12.5px] leading-6" tabindex="0"><span class="text-rail-muted">Authorization: Bearer pos_live_…
Idempotency-Key: 9b4e2f10-3a2c-4f11</span>

{
  "items": [{ "product_id": 1, "qty": 2 }],
  "payments": [
    { "method": "pix",  "amount_cents": 1000 },
    { "method": "cash", "amount_cents": 300 }
  ]
}</pre>
            <div class="border-t border-rail-border px-4 py-2.5 font-mono text-xs text-rail-muted">{{ __('landing.conecta.webhook_label') }}: sha256=…</div>
            <pre class="overflow-x-auto px-5 pb-5 font-mono text-[12.5px] leading-6" tabindex="0">{
  "id": "…",
  "event": "sale.created",
  "occurred_at": "…",
  "data": { "code": "000123", "total_cents": 1300, … }
}</pre>
        </div>
    </div>
</section>
