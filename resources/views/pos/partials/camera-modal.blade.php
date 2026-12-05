{{-- Leitura de código de barras pela câmera --}}
<div x-show="cameraOpen" x-transition class="fixed inset-0 z-50 flex items-center justify-center bg-foreground/60 p-4" style="display:none">
    <div class="w-full max-w-md rounded-[999px] border border-border bg-card p-5 shadow-float">
        <div class="flex items-center justify-between">
            <h2 class="text-base font-bold">Aponte para o código de barras</h2>
            <button type="button" @click="stopCamera()" class="rounded-[12px] bg-muted px-3 py-1 text-sm font-semibold">Fechar</button>
        </div>
        <video x-ref="cameraVideo" playsinline muted class="mt-3 aspect-video w-full rounded-[16px] bg-background object-cover"></video>
    </div>
</div>
