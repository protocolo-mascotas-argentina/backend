<div {{ $attributes->merge(['class' => 'rounded-2xl border border-orange-200 bg-orange-50 p-5 dark:border-orange-800 dark:bg-orange-950/30']) }}>
    <div class="flex flex-wrap items-start gap-4">
        @if($thumbnailUrl)
            <div class="h-20 w-20 shrink-0 overflow-hidden rounded-xl shadow-sm ring-1 ring-orange-200 dark:ring-orange-800">
                <img src="{{ $thumbnailUrl }}" alt="Calco adhesiva de Misión Mascota" loading="lazy"
                     class="h-full w-full origin-[52%_58%] scale-[1.8] object-cover">
            </div>
        @else
            <div class="text-3xl" aria-hidden="true">🏷️</div>
        @endif
        <div class="min-w-[14rem] flex-1">
            <p class="font-bold text-gray-900 dark:text-gray-100">{{ $heading }}</p>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">{{ $text }}</p>
        </div>
    </div>
    <div class="mt-4 flex flex-wrap gap-3">
        <a href="{{ route('store.calcos.index') }}"
           class="inline-flex items-center justify-center rounded-xl bg-orange-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-orange-700">
            Ver packs de calcos
        </a>
        <a href="{{ $whatsAppLink }}" target="_blank" rel="noopener"
           class="inline-flex items-center justify-center rounded-xl border border-orange-300 px-4 py-2 text-sm font-semibold text-orange-700 transition hover:bg-orange-100 dark:border-orange-700 dark:text-orange-300 dark:hover:bg-orange-900/30">
            Consultar por WhatsApp
        </a>
        @if($showPrintLink)
            <a href="{{ route('store.calcos.print') }}"
               class="inline-flex items-center justify-center px-2 py-2 text-sm font-semibold text-orange-700 hover:underline dark:text-orange-300">
                Imprimirlas vos
            </a>
        @endif
    </div>
</div>
