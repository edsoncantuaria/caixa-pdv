{{-- Uma linha por assunto, com link para a tela real --}}
<section class="como mx-auto mt-16 max-w-[680px] px-5 lg:px-0" id="como" aria-labelledby="h-como">
    <h2 id="h-como" class="text-2xl font-extrabold tracking-tight">{{ __('landing.como.title') }}</h2>
    <ul class="mt-4 list-none p-0">
        @foreach(__('landing.como.lines') as $line)
            <li class="flex flex-wrap items-baseline gap-x-3 gap-y-1 border-b border-border py-3 text-[15px] last:border-b-0">
                <strong class="min-w-[76px] font-extrabold">{{ $line['key'] }}</strong>
                <span class="min-w-[200px] flex-1 text-muted-foreground">{{ $line['text'] }}</span>
                @if($line['key'] === 'Cobra')
                    <a href="{{ route('pos.index') }}" class="whitespace-nowrap text-[13.5px] font-bold text-primary-text no-underline hover:underline hover:underline-offset-[3px]">{{ $line['label'] }} →</a>
                @elseif($line['key'] === 'Emite')
                    <a href="{{ route('sales.index') }}" class="whitespace-nowrap text-[13.5px] font-bold text-primary-text no-underline hover:underline hover:underline-offset-[3px]">{{ $line['label'] }} →</a>
                @elseif($line['key'] === 'Fecha')
                    <a href="{{ route('cash.index') }}" class="whitespace-nowrap text-[13.5px] font-bold text-primary-text no-underline hover:underline hover:underline-offset-[3px]">{{ $line['label'] }} →</a>
                @else
                    <a href="{{ route('products.index') }}" class="whitespace-nowrap text-[13.5px] font-bold text-primary-text no-underline hover:underline hover:underline-offset-[3px]">{{ $line['label'] }} →</a>
                @endif
            </li>
        @endforeach
    </ul>
</section>
