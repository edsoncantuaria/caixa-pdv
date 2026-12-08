{{-- Categorias + catálogo sempre à vista (sem gaveta para vender) --}}
<div class="flex flex-wrap gap-2" role="group" aria-label="Filtrar por categoria">
    <button type="button" @click="selectedCategory = 'all'; activeResult = 0" :class="selectedCategory === 'all' ? 'bg-foreground text-background border-foreground font-extrabold' : 'bg-card text-muted-foreground border-border hover:bg-muted hover:text-foreground'" class="h-11 rounded-[999px] border px-[18px] text-[13.5px] font-bold">Todos</button>
    @foreach($categories as $cat)
        <button type="button" @click="selectedCategory = '{{ $cat->id }}'; activeResult = 0" :class="selectedCategory === '{{ $cat->id }}' ? 'bg-foreground text-background border-foreground font-extrabold' : 'bg-card text-muted-foreground border-border hover:bg-muted hover:text-foreground'" class="h-11 rounded-[999px] border px-[18px] text-[13.5px] font-bold">{{ $cat->name }}</button>
    @endforeach
</div>
