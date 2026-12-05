{{-- Formulário de fechamento: conferência, contagem, justificativa, movimentações e fita --}}
<form
    method="POST"
    action="{{ route('cash.close') }}"
    class="grid items-start gap-6 xl:grid-cols-[minmax(0,1fr)_380px]"
    @submit.prevent="askClose($el)"
    x-data="cashCloseForm({
        exp: @js($expectedMap),
        counted: @js($countedInit),
        hide: @js($hideExpected),
        reason: @js(old('difference_reason', '')),
        registerCode: @js($active->code),
    })"
>
    @csrf

    <div class="min-w-0 space-y-6">
        @include('cash.partials.count-table')
        @include('cash.partials.bills-counter')
        @include('cash.partials.difference-reason')
        @include('cash.partials.movement-section')
    </div>

    @include('cash.partials.closing-tape')
</form>

<form id="movement-form" method="POST" action="{{ route('cash.movement') }}" class="hidden">@csrf</form>
