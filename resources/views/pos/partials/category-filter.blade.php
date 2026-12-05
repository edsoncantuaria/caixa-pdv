{{-- Filtro de categorias --}}
<div class="-mx-4 flex gap-2 overflow-x-auto px-4 pb-1 sm:mx-0 sm:flex-wrap sm:overflow-visible sm:px-0" role="group" aria-label="Filtrar por categoria">
    <button type="button" @click="selectedCategory = 'all'" :class="selectedCategory === 'all' ? 'bg-foreground text-background border-foreground' : 'bg-card text-foreground border-border hover:bg-muted'" class="h-10 shrink-0 rounded-[999px] border px-4 text-sm font-semibold">Todos</button>
    @foreach($categories as $cat)
        <button type="button" @click="selectedCategory = '{{ $cat->id }}'" :class="selectedCategory === '{{ $cat->id }}' ? 'bg-foreground text-background border-foreground' : 'bg-card text-foreground border-border hover:bg-muted'" class="h-10 shrink-0 rounded-[999px] border px-4 text-sm font-semibold">{{ $cat->name }}</button>
    @endforeach
</div>
