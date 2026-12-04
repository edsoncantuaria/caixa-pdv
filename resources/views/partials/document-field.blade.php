{{-- CPF/CNPJ com máscara e busca de CNPJ (preenche nome e cidade quando vazios). --}}
@props(['id', 'value' => null, 'label' => 'CPF/CNPJ (opcional)', 'nameId', 'cityId'])
<div x-data="documentField({ url: '{{ route('cnpj.show', ['cnpj' => '__CNPJ__'], false) }}', nameId: '{{ $nameId }}', cityId: '{{ $cityId }}' })" x-init="value = $refs.doc.value">
    <label for="{{ $id }}" class="block text-sm font-semibold">{{ $label }}</label>
    <div class="mt-1 flex gap-2">
        <input id="{{ $id }}" name="document" x-ref="doc" x-model="value" @input="mask()" value="{{ old('document', $value) }}" maxlength="18" inputmode="numeric" placeholder="CPF ou CNPJ" aria-describedby="{{ $id }}_status" class="h-11 min-w-0 flex-1 rounded-[8px] border border-input bg-background px-3 text-sm">
        <button type="button" x-show="isCnpj()" x-cloak @click="lookup()" :disabled="loading" x-text="loading ? 'Buscando...' : 'Buscar CNPJ'" class="h-11 shrink-0 rounded-[8px] border border-input bg-background px-3 text-sm font-semibold hover:bg-muted disabled:opacity-60"></button>
    </div>
    <p id="{{ $id }}_status" role="status" aria-live="polite" x-text="status" class="mt-1 text-xs text-muted-foreground"></p>
    @error('document') <p class="mt-1 text-xs font-semibold text-destructive">{{ $message }}</p> @enderror
</div>
