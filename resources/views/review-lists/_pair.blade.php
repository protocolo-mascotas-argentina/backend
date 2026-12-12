{{--
    One pair, photos first. Dates, places and scores stay behind a toggle on
    purpose: families tend to discard a pair because they do not believe the
    animal could have walked that far, before they even look at it.
--}}
<div class="flex flex-col gap-4" x-data="{ details: false }">
    @if ($card->entry->isSighting() && ! ($hideSightingWarning ?? false))
        <x-review-lists.advice tone="urgent" title="Avistaje: nadie retuvo a esta mascota">
            @if ($card->seenAgo())
                <p class="mb-1 text-base font-semibold">
                    Vista <time datetime="{{ $card->seenAt->toIso8601String() }}" title="{{ $card->seenAt->format('d/m/Y H:i') }}">{{ $card->seenAgo() }}</time>
                </p>
            @endif
            Alguien la vio en la calle y nos avisó, pero no pudo resguardarla. No siempre podemos confirmar la
            información recibida, por lo que recomendamos actuar con rapidez, pero también con criterio y prudencia.
            Si creés que puede ser tu mascota, revisá la fecha y la zona. Ante cualquier duda, contactanos para
            recibir orientación.
        </x-review-lists.advice>
    @endif

    @if (! $card->entry->isSighting() && ! ($hideFoundDisclaimer ?? false))
        <x-review-lists.advice tone="caution" title="Mascota en tránsito">
            Misión Mascota hace todo lo posible por promover la retención y el tránsito responsable, pero no puede
            garantizar que la mascota siga en tránsito: eso depende de la voluntad y las posibilidades de cada
            persona que la tiene. Si creés que es tu mascota, contactala cuanto antes.
        </x-review-lists.advice>
    @endif

    @if (! $card->isOpen)
        <div><span class="dui-badge dui-badge-neutral">{{ $card->closedLabel }}</span></div>
    @endif

    @if ($card->pictureUrl)
        <img src="{{ $card->pictureUrl }}" alt="Foto de las dos mascotas, una al lado de la otra"
             class="w-full rounded-xl" loading="lazy">
    @endif

    {{-- Side by side even on phones: the point is to look at both at once. --}}
    <div class="grid grid-cols-2 gap-3 sm:gap-4">
        @foreach ([$card->lost, $card->counterpart] as $side)
            <div class="flex min-w-0 flex-col gap-2">
                <div class="text-xs uppercase tracking-wide text-base-content/60">{{ $side->side }}</div>
                @if (count($side->photoUrls) > 0)
                    <x-review-lists.photo-swap :photo-urls="$side->photoUrls" :label="$side->side" />
                @else
                    <p class="text-sm text-base-content/60">Esta publicación no tiene fotos.</p>
                @endif
            </div>
        @endforeach
    </div>

    @if ($card->entry->note)
        <blockquote class="border-l-4 border-primary pl-3 text-sm text-base-content/80">{{ $card->entry->note }}</blockquote>
    @endif

    <div>
        <button type="button" class="dui-btn dui-btn-ghost dui-btn-sm" @click="details = ! details" :aria-expanded="details">
            <span x-text="details ? 'Ocultar los datos' : 'Ver fecha, zona y más datos'"></span>
        </button>
    </div>

    <div x-show="details" x-cloak class="flex flex-col gap-3 rounded-xl bg-base-200 p-4 text-sm">
        <p class="text-xs text-base-content/60">
            Las mascotas perdidas pueden recorrer muchos kilómetros y aparecer días después. Mirá primero las fotos.
        </p>
        <div class="flex flex-wrap gap-2">
            <span class="dui-badge dui-badge-ghost font-mono">{{ $card->reference }}</span>
            <span class="dui-badge dui-badge-ghost">{{ $card->kindLabel }}</span>
            @if ($card->entry->snapshot_match)
                <span class="dui-badge dui-badge-ghost">{{ $card->entry->snapshot_match }}% de similitud</span>
            @endif
            @if ($card->entry->snapshot_distance !== null)
                <span class="dui-badge dui-badge-ghost">a {{ (int) $card->entry->snapshot_distance }} km</span>
            @endif
        </div>
        <div class="grid gap-3 sm:grid-cols-2">
            @foreach ([$card->lost, $card->counterpart] as $side)
                <div class="flex flex-col gap-1">
                    <div class="font-semibold">{{ $side->side }} · {{ $side->reference }}</div>
                    @if ($side->name)
                        <div>{{ $side->name }}</div>
                    @endif
                    @if ($side->date)
                        <div class="text-base-content/70">{{ $side->date }}</div>
                    @endif
                    @if ($side->area)
                        <div class="text-base-content/70">{{ $side->area }}</div>
                    @endif
                    @if ($side->url)
                        <a href="{{ $side->url }}" target="_blank" rel="noopener" class="dui-link">Ver la publicación</a>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</div>
