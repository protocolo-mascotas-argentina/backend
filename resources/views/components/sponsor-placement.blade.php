{{-- Patrocinio pago. Deliberadamente distinto de una publicación de mascota:
     sin colores de urgencia, sin animación y con la tarjeta completa no
     clicleable, para que el clic sea siempre una acción intencional. --}}
<aside class="my-6 rounded-lg border border-gray-300 bg-gray-50 p-4 dark:border-gray-600 dark:bg-gray-800"
       aria-label="{{ __('sponsors.public.zone_label') }}">
    <p class="text-xs font-semibold uppercase tracking-wide text-gray-600 dark:text-gray-300">
        {{ __('sponsors.public.zone_label') }}
    </p>

    <div class="mt-3 flex flex-col gap-3 sm:flex-row sm:items-center">
        @if($sponsor->logoUrl)
            <img src="{{ $sponsor->logoUrl }}"
                 alt="{{ $sponsor->logoAlt() }}"
                 loading="lazy"
                 class="h-16 w-32 flex-none object-contain" />
        @endif

        <div class="min-w-0">
            <p class="font-bold text-gray-900 dark:text-white">{{ $sponsor->sponsorName }}</p>
            <p class="text-sm text-gray-700 dark:text-gray-300">{{ $sponsor->message }}</p>
            <p class="mt-1 text-xs text-gray-600 dark:text-gray-400">
                {{ __('sponsors.public.supports_zone', ['sponsor' => $sponsor->sponsorName, 'zone' => $sponsor->zoneName]) }}
            </p>
        </div>
    </div>

    <div class="mt-4">
        <a href="{{ $sponsor->ctaUrl() }}"
           target="_blank"
           rel="sponsored noopener noreferrer"
           class="inline-flex items-center rounded border border-gray-400 bg-white px-4 py-2 text-sm font-semibold text-gray-900 hover:bg-gray-100 focus:outline-none focus:ring-2 focus:ring-gray-500 focus:ring-offset-2 dark:border-gray-500 dark:bg-gray-700 dark:text-white dark:hover:bg-gray-600">
            {{ __('sponsors.public.cta') }}
        </a>
    </div>

    <p class="mt-3 text-xs text-gray-500 dark:text-gray-400">
        {{ __('sponsors.public.disclosure') }}
    </p>
</aside>
