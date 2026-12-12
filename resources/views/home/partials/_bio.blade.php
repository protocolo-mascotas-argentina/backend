{{-- Profile-style masthead: says what this place is before the photos take over. --}}
<header class="mx-auto max-w-[975px] px-4 pb-6 pt-6 sm:px-6 sm:pb-8 sm:pt-10">
    <div class="flex items-center gap-5 sm:gap-10">
        <img src="{{ asset('/img/logo/misionmascota-logo-square.png') }}"
             alt="Misión Mascota"
             width="128"
             height="128"
             class="h-20 w-20 shrink-0 rounded-full bg-base-100 object-cover ring-1 ring-base-300 sm:h-32 sm:w-32">

        <dl class="grid flex-1 grid-cols-3 gap-1 sm:max-w-lg sm:gap-6">
            <a href="{{ route('listing.lost.index') }}" class="rounded-btn px-1 py-1 text-center transition-colors hover:bg-base-200">
                <dd class="text-lg font-semibold tabular-nums sm:text-xl">{{ number_format($counts['lost'], 0, ',', '.') }}</dd>
                <dt class="flex items-center justify-center gap-1.5 text-[11px] text-base-content/60 sm:text-sm">
                    <span class="h-2.5 w-2.5 rounded-full bg-error sm:h-3 sm:w-3"></span>
                    buscadas
                </dt>
            </a>
            <a href="{{ route('listing.found.index') }}" class="rounded-btn px-1 py-1 text-center transition-colors hover:bg-base-200">
                <dd class="text-lg font-semibold tabular-nums sm:text-xl">{{ number_format($counts['found'], 0, ',', '.') }}</dd>
                <dt class="flex items-center justify-center gap-1.5 text-[11px] text-base-content/60 sm:text-sm">
                    <span class="h-2.5 w-2.5 rounded-full bg-success sm:h-3 sm:w-3"></span>
                    en tránsito
                </dt>
            </a>
            <a href="{{ route('listing.seen.index') }}" class="rounded-btn px-1 py-1 text-center transition-colors hover:bg-base-200">
                <dd class="text-lg font-semibold tabular-nums sm:text-xl">{{ number_format($counts['seen'], 0, ',', '.') }}</dd>
                <dt class="flex items-center justify-center gap-1.5 text-[11px] text-base-content/60 sm:text-sm">
                    <span class="h-2.5 w-2.5 rounded-full bg-info sm:h-3 sm:w-3"></span>
                    avistadas
                </dt>
            </a>
        </dl>
    </div>

    <div class="mt-5 max-w-2xl">
        <h1 class="flex items-center gap-1.5 text-base font-semibold sm:text-lg">
            Misión Mascota
        </h1>
        <p class="text-sm text-base-content/60">Red de ayuda a mascotas perdidas · Argentina 🇦🇷</p>

        <x-mobile-app.cta class="mt-4" />

        <x-wall-members class="mt-4" :count="$membersCount" :faces="$memberFaces" />

        <p class="mt-2 text-sm leading-6">
            Muro con lo último que publicó la comunidad: mascotas <span class="font-medium">perdidas</span>,
            <span class="font-medium">encontradas</span> en tránsito y <span class="font-medium">avistadas</span> en la calle.
            Tocá una foto para ver los datos del caso.
        </p>

    </div>

    <x-case-update-notice class="mt-4" />
</header>
