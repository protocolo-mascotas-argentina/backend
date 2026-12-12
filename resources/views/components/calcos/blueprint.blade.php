<figure
    x-data="{ artwork: true, bleed: true, safe: true, cut: true, trimmed: false }"
    {{ $attributes->merge(['class' => 'overflow-hidden rounded-2xl border border-sky-200 bg-[#f4f8fc] text-sky-900 shadow-sm dark:border-sky-900 dark:bg-[#0b1d3a] dark:text-sky-100']) }}
>
    <div class="flex flex-wrap items-center gap-2 border-b border-sky-200 px-4 py-3 font-mono text-[11px] uppercase tracking-wider dark:border-sky-900">
        <span class="mr-auto text-sky-700 dark:text-sky-300">Plano · escala 1:1 al imprimir · diseño de muestra</span>
        <button type="button" @click="artwork = !artwork" :aria-pressed="artwork" :class="artwork ? 'bg-sky-900 text-white dark:bg-sky-100 dark:text-sky-950' : 'text-sky-700 dark:text-sky-300'" class="rounded-full border border-sky-300 px-3 py-1 transition dark:border-sky-700">Diseño</button>
        <button type="button" @click="bleed = !bleed" :aria-pressed="bleed" :class="bleed ? 'bg-amber-500 text-white' : 'text-sky-700 dark:text-sky-300'" class="rounded-full border border-amber-400 px-3 py-1 transition">Sangrado</button>
        <button type="button" @click="cut = !cut" :aria-pressed="cut" :class="cut ? 'bg-fuchsia-600 text-white' : 'text-sky-700 dark:text-sky-300'" class="rounded-full border border-fuchsia-500 px-3 py-1 transition">Corte</button>
        <button type="button" @click="safe = !safe" :aria-pressed="safe" :class="safe ? 'bg-emerald-600 text-white' : 'text-sky-700 dark:text-sky-300'" class="rounded-full border border-emerald-500 px-3 py-1 transition">Zona segura</button>
        @if($previewUrl)
            <button type="button" @click="trimmed = !trimmed" :aria-pressed="trimmed" :class="trimmed ? 'bg-sky-900 text-white dark:bg-sky-100 dark:text-sky-950' : 'text-sky-700 dark:text-sky-300'" class="rounded-full border border-sky-300 px-3 py-1 transition dark:border-sky-700">Ver recortada</button>
        @endif
    </div>

    <svg viewBox="{{ $viewBox }}" class="block h-auto w-full" role="img" aria-labelledby="{{ $id }}-title" font-family="ui-monospace, SFMono-Regular, Menlo, monospace">
        <title id="{{ $id }}-title">Plano de {{ $model->name }}: corte de {{ $widthDimension['label'] }}, {{ $bleedCallout['label'] }}, {{ $safeCallout['label'] }}</title>
        <defs>
            <pattern id="{{ $id }}-grid-minor" width="5" height="5" patternUnits="userSpaceOnUse">
                <path d="M 5 0 L 0 0 0 5" fill="none" stroke="currentColor" stroke-width="0.08" opacity="0.25"/>
            </pattern>
            <pattern id="{{ $id }}-grid" width="25" height="25" patternUnits="userSpaceOnUse">
                <rect width="25" height="25" fill="url(#{{ $id }}-grid-minor)"/>
                <path d="M 25 0 L 0 0 0 25" fill="none" stroke="currentColor" stroke-width="0.18" opacity="0.3"/>
            </pattern>
            <marker id="{{ $id }}-arrow" viewBox="0 0 6 6" refX="3" refY="3" markerWidth="2.4" markerHeight="2.4" orient="auto-start-reverse">
                <path d="M 0 0 L 6 3 L 0 6 z" fill="currentColor"/>
            </marker>
            <clipPath id="{{ $id }}-trim">
                @if($isCircle)
                    <ellipse cx="{{ $trim['cx'] }}" cy="{{ $trim['cy'] }}" rx="{{ $trim['width'] / 2 }}" ry="{{ $trim['height'] / 2 }}"/>
                @else
                    <rect x="{{ $trim['x'] }}" y="{{ $trim['y'] }}" width="{{ $trim['width'] }}" height="{{ $trim['height'] }}" rx="{{ $trim['rx'] }}"/>
                @endif
            </clipPath>
        </defs>

        <rect width="100%" height="100%" fill="url(#{{ $id }}-grid)"/>

        {{-- Master canvas --}}
        <rect x="{{ $canvas['x'] }}" y="{{ $canvas['y'] }}" width="{{ $canvas['width'] }}" height="{{ $canvas['height'] }}" class="fill-white dark:fill-[#10264a]" stroke="currentColor" stroke-width="0.15" opacity="0.95"/>

        @if($previewUrl)
            <image x-show="artwork" href="{{ $previewUrl }}" x="{{ $canvas['x'] }}" y="{{ $canvas['y'] }}" width="{{ $canvas['width'] }}" height="{{ $canvas['height'] }}" preserveAspectRatio="none" :clip-path="trimmed ? 'url(#{{ $id }}-trim)' : null"/>
        @endif

        {{-- Bleed band --}}
        <g x-show="bleed" class="text-amber-500">
            <rect x="{{ $canvas['x'] }}" y="{{ $canvas['y'] }}" width="{{ $canvas['width'] }}" height="{{ $canvas['height'] }}" fill="none" stroke="currentColor" stroke-width="0.35" stroke-dasharray="1.2 0.8"/>
            <polyline points="{{ $bleedCallout['x'] }},{{ $bleedCallout['y'] }} {{ $bleedCallout['labelX'] + 21 }},{{ $bleedCallout['labelY'] - 1 }} {{ $bleedCallout['labelX'] }},{{ $bleedCallout['labelY'] - 1 }}" fill="none" stroke="currentColor" stroke-width="0.2"/>
            <circle cx="{{ $bleedCallout['x'] }}" cy="{{ $bleedCallout['y'] }}" r="0.6" fill="currentColor"/>
            <text x="{{ $bleedCallout['labelX'] }}" y="{{ $bleedCallout['labelY'] - 1.8 }}" font-size="2.3" fill="currentColor">{{ $bleedCallout['label'] }}</text>
        </g>

        {{-- Safe zone --}}
        <g x-show="safe" class="text-emerald-600 dark:text-emerald-400">
            @if($isCircle)
                <ellipse cx="{{ $trim['cx'] }}" cy="{{ $trim['cy'] }}" rx="{{ $safe['width'] / 2 }}" ry="{{ $safe['height'] / 2 }}" fill="none" stroke="currentColor" stroke-width="0.3" stroke-dasharray="0.6 0.9"/>
            @else
                <rect x="{{ $safe['x'] }}" y="{{ $safe['y'] }}" width="{{ $safe['width'] }}" height="{{ $safe['height'] }}" rx="{{ $safe['rx'] }}" fill="none" stroke="currentColor" stroke-width="0.3" stroke-dasharray="0.6 0.9"/>
            @endif
            <polyline points="{{ $safeCallout['x'] }},{{ $safeCallout['y'] }} {{ $safeCallout['labelX'] + 21 }},{{ $safeCallout['labelY'] + 1 }} {{ $safeCallout['labelX'] }},{{ $safeCallout['labelY'] + 1 }}" fill="none" stroke="currentColor" stroke-width="0.2"/>
            <circle cx="{{ $safeCallout['x'] }}" cy="{{ $safeCallout['y'] }}" r="0.6" fill="currentColor"/>
            <text x="{{ $safeCallout['labelX'] }}" y="{{ $safeCallout['labelY'] + 0.2 }}" font-size="2.3" fill="currentColor">{{ $safeCallout['label'] }}</text>
        </g>

        {{-- Cut line --}}
        <g x-show="cut" class="text-fuchsia-600 dark:text-fuchsia-400">
            @if($isCircle)
                <ellipse cx="{{ $trim['cx'] }}" cy="{{ $trim['cy'] }}" rx="{{ $trim['width'] / 2 }}" ry="{{ $trim['height'] / 2 }}" fill="none" stroke="currentColor" stroke-width="0.45"/>
            @else
                <rect x="{{ $trim['x'] }}" y="{{ $trim['y'] }}" width="{{ $trim['width'] }}" height="{{ $trim['height'] }}" rx="{{ $trim['rx'] }}" fill="none" stroke="currentColor" stroke-width="0.45"/>
            @endif
            @if($radiusCallout)
                <line x1="{{ $radiusCallout['x'] }}" y1="{{ $radiusCallout['y'] }}" x2="{{ $radiusCallout['labelX'] }}" y2="{{ $radiusCallout['labelY'] - 2.5 }}" stroke="currentColor" stroke-width="0.2"/>
                <text x="{{ $radiusCallout['labelX'] }}" y="{{ $radiusCallout['labelY'] }}" font-size="2.3" fill="currentColor">{{ $radiusCallout['label'] }}</text>
            @endif
        </g>

        {{-- Centre mark and crop marks --}}
        <g stroke="currentColor" stroke-width="0.15" opacity="0.7">
            <line x1="{{ $trim['cx'] - 3 }}" y1="{{ $trim['cy'] }}" x2="{{ $trim['cx'] + 3 }}" y2="{{ $trim['cy'] }}"/>
            <line x1="{{ $trim['cx'] }}" y1="{{ $trim['cy'] - 3 }}" x2="{{ $trim['cx'] }}" y2="{{ $trim['cy'] + 3 }}"/>
            @foreach($cropMarks as $mark)
                <line x1="{{ $mark['x1'] }}" y1="{{ $mark['y1'] }}" x2="{{ $mark['x2'] }}" y2="{{ $mark['y2'] }}"/>
            @endforeach
        </g>

        {{-- Dimensions --}}
        <g stroke="currentColor" stroke-width="0.18" fill="currentColor">
            <line x1="{{ $canvasDimension['x1'] }}" y1="{{ $canvasDimension['y'] }}" x2="{{ $canvasDimension['x2'] }}" y2="{{ $canvasDimension['y'] }}" marker-start="url(#{{ $id }}-arrow)" marker-end="url(#{{ $id }}-arrow)"/>
            <line x1="{{ $canvasDimension['x1'] }}" y1="{{ $canvasDimension['y'] - 2 }}" x2="{{ $canvasDimension['x1'] }}" y2="{{ $canvas['y'] - 1 }}" opacity="0.6"/>
            <line x1="{{ $canvasDimension['x2'] }}" y1="{{ $canvasDimension['y'] - 2 }}" x2="{{ $canvasDimension['x2'] }}" y2="{{ $canvas['y'] - 1 }}" opacity="0.6"/>
            <text x="{{ ($canvasDimension['x1'] + $canvasDimension['x2']) / 2 }}" y="{{ $canvasDimension['y'] - 1.5 }}" font-size="2.6" text-anchor="middle" stroke="none" opacity="0.75">{{ $canvasDimension['label'] }}</text>

            <line x1="{{ $widthDimension['x1'] }}" y1="{{ $widthDimension['y'] }}" x2="{{ $widthDimension['x2'] }}" y2="{{ $widthDimension['y'] }}" marker-start="url(#{{ $id }}-arrow)" marker-end="url(#{{ $id }}-arrow)"/>
            <line x1="{{ $widthDimension['x1'] }}" y1="{{ $widthDimension['extensionFromY'] }}" x2="{{ $widthDimension['x1'] }}" y2="{{ $widthDimension['y'] + 2 }}" stroke-dasharray="0.8 0.6" opacity="0.6"/>
            <line x1="{{ $widthDimension['x2'] }}" y1="{{ $widthDimension['extensionFromY'] }}" x2="{{ $widthDimension['x2'] }}" y2="{{ $widthDimension['y'] + 2 }}" stroke-dasharray="0.8 0.6" opacity="0.6"/>
            <text x="{{ ($widthDimension['x1'] + $widthDimension['x2']) / 2 }}" y="{{ $widthDimension['y'] + 5 }}" font-size="3.6" font-weight="700" text-anchor="middle" stroke="none">{{ $widthDimension['label'] }}</text>

            @if($hasHeightDimension)
                <line x1="{{ $heightDimension['x'] }}" y1="{{ $heightDimension['y1'] }}" x2="{{ $heightDimension['x'] }}" y2="{{ $heightDimension['y2'] }}" marker-start="url(#{{ $id }}-arrow)" marker-end="url(#{{ $id }}-arrow)"/>
                <line x1="{{ $heightDimension['extensionFromX'] }}" y1="{{ $heightDimension['y1'] }}" x2="{{ $heightDimension['x'] + 2 }}" y2="{{ $heightDimension['y1'] }}" stroke-dasharray="0.8 0.6" opacity="0.6"/>
                <line x1="{{ $heightDimension['extensionFromX'] }}" y1="{{ $heightDimension['y2'] }}" x2="{{ $heightDimension['x'] + 2 }}" y2="{{ $heightDimension['y2'] }}" stroke-dasharray="0.8 0.6" opacity="0.6"/>
                <text x="{{ $heightDimension['x'] + 5 }}" y="{{ ($heightDimension['y1'] + $heightDimension['y2']) / 2 }}" font-size="3.6" font-weight="700" text-anchor="middle" stroke="none" transform="rotate(90 {{ $heightDimension['x'] + 5 }} {{ ($heightDimension['y1'] + $heightDimension['y2']) / 2 }})">{{ $heightDimension['label'] }}</text>
            @endif
        </g>
    </svg>

    {{ $slot }}
</figure>
