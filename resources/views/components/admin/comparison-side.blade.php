@props(['side', 'tone' => 'info'])

<section @class([
    'dui-card overflow-hidden border shadow-sm',
    'border-error/40' => $tone === 'error',
    'border-info/40' => $tone === 'info',
])>
    <header @class([
        'border-b px-4 py-3',
        'border-error/40 bg-error/10' => $tone === 'error',
        'border-info/40 bg-info/10' => $tone === 'info',
    ])>
        <h3 class="font-semibold">{{ $side['label'] }}</h3>
    </header>

    @if ($side['post'] === null)
        <div class="p-4 text-sm text-error">Registro eliminado</div>
    @else
        <div class="flex flex-col gap-4 bg-base-100 p-4">
            <div class="flex gap-4">
                @if ($side['thumbnail'])
                    <img src="{{ $side['thumbnail'] }}" alt="{{ $side['name'] }}" loading="lazy"
                         class="h-24 w-24 rounded-lg object-cover">
                @else
                    <div class="flex h-24 w-24 items-center justify-center rounded-lg bg-base-200 text-xs text-base-content/40">
                        Sin foto
                    </div>
                @endif

                <div class="min-w-0">
                    <p class="text-lg font-bold">{{ $side['name'] }}</p>
                    <p class="text-sm text-base-content/60">
                        ID {{ $side['label'] }}: #{{ $side['post']->id }} · Ficha: #{{ $side['post']->petable_id ?? '-' }}
                    </p>
                    <p class="mt-1"><x-ui.post-status-badge :status="$side['status']" /></p>
                    @if ($side['date'])
                        <p class="mt-1 text-sm text-base-content/60">{{ $side['dateLabel'] }} {{ $side['date'] }}</p>
                    @endif
                </div>
            </div>

            @if ($side['attributes'] === [])
                <p class="text-sm text-error">Sin datos de Pet (petable es null).</p>
            @else
                <dl class="grid grid-cols-2 gap-2 text-sm">
                    @foreach ($side['attributes'] as $label => $value)
                        <div>
                            <dt class="inline text-base-content/50">{{ $label }}:</dt>
                            <dd class="inline font-medium">{{ $value }}</dd>
                        </div>
                    @endforeach
                </dl>

                <div class="border-t border-base-300 pt-2 text-sm">
                    <p class="text-base-content/50">Colores</p>
                    <div class="mt-1 flex flex-wrap gap-2">
                        @forelse ($side['coatColors'] as $color)
                            <span class="flex items-center gap-1">
                                <span class="h-5 w-5 rounded border border-base-300" style="background-color: {{ $color }}"></span>
                                <span class="text-xs text-base-content/60">{{ $color }}</span>
                            </span>
                        @empty
                            <span class="text-xs text-base-content/30">Sin colores cargados</span>
                        @endforelse
                    </div>
                </div>

                @if ($side['eyesColor'])
                    <p class="text-sm">
                        <span class="text-base-content/50">Color ojos:</span>
                        <span class="ml-1 inline-flex items-center gap-1">
                            <span class="h-4 w-4 rounded border border-base-300" style="background-color: {{ $side['eyesColor'] }}"></span>
                            <span class="text-xs text-base-content/60">{{ $side['eyesColor'] }}</span>
                        </span>
                    </p>
                @endif

                @if ($side['collarColor'])
                    <p class="text-sm">
                        <span class="text-base-content/50">Color collar:</span>
                        <span class="ml-1 inline-flex items-center gap-1">
                            <span class="h-4 w-4 rounded border border-base-300" style="background-color: {{ $side['collarColor'] }}"></span>
                            <span class="text-xs text-base-content/60">{{ $side['collarColor'] }}</span>
                        </span>
                    </p>
                @endif
            @endif

            @if ($side['address'] || $side['coordinates'])
                <div class="border-t border-base-300 pt-2 text-sm">
                    <span class="text-base-content/50">Ubicación:</span>
                    <span>{{ $side['address'] ?: 'Sin dirección' }}</span>
                    @if ($side['coordinates'])
                        <p class="font-mono text-xs text-base-content/40">{{ $side['coordinates'] }}</p>
                    @endif
                </div>
            @endif
        </div>
    @endif
</section>
