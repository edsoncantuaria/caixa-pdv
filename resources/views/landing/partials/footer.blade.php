<footer class="border-t border-border px-5 py-8 text-sm text-muted-foreground lg:px-10">
    <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
        <p><strong class="text-foreground">Point Of Sale (P.O.S.)</strong> · {{ __('landing.footer.license') }} {{ __('landing.footer.text') }}</p>
        <p class="flex items-center gap-4">
            <a href="{{ route('api.docs') }}" class="underline hover:text-foreground">API v1</a>
            <span>{{ __('landing.footer.by') }} <a href="https://edsondev.com.br" target="_blank" rel="noopener" class="font-semibold text-foreground underline">edsondev.com.br</a></span>
        </p>
    </div>
</footer>
