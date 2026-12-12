@props(['pet', 'step'])

{{--
    One step of the recorrido. A step whose day has not arrived is dimmed and
    keeps its actions out of the way: it stays readable so the person can see
    what is coming, without competing with what they should do today.
--}}
<article id="paso-{{ $step['id'] }}"
    x-data="petJourneyStep({
        status: '{{ $step['status']->value }}',
        statusLabel: @js($step['statusLabel']),
        isDone: {{ $step['isDone'] ? 'true' : 'false' }},
        isSnoozed: {{ $step['isSnoozed'] ? 'true' : 'false' }},
        autoDetected: {{ $step['wasAutoDetected'] ? 'true' : 'false' }},
    })"
    @class([
        'dui-card border p-5 transition-opacity sm:p-6',
        'opacity-50 hover:opacity-100' => ! $step['isDue'],
        'border-base-300' => ! $step['isDue'],
    ])
    :class="{
        'border-success/50 bg-success/5': isDone,
        'border-base-300': !isDone && !isSnoozed,
        'border-base-300 opacity-60': isSnoozed,
        'opacity-60': loading,
    }">

    <div class="flex items-start justify-between gap-4">
        <div class="min-w-0">
            <h3 class="journey-note text-lg font-bold text-base-content" :class="{ 'line-through opacity-70': isDone }">
                {{ $step['title'] }}
            </h3>
            <p class="journey-note mt-2 text-base-content/80">{{ $step['body'] }}</p>
        </div>

        <div class="flex shrink-0 flex-col items-end gap-2">
            <span class="dui-badge dui-badge-sm"
                  :class="{ 'dui-badge-success': isDone }"
                  x-text="statusLabel">{{ $step['statusLabel'] }}</span>

            @if (! $step['isDue'])
                <span class="dui-badge dui-badge-ghost dui-badge-sm">{{ $step['dueLabel'] }}</span>
            @endif
        </div>
    </div>

    @if ($step['video'])
        <div class="mt-5 overflow-hidden rounded-lg border border-base-300">
            <div class="aspect-video">
                <iframe src="{{ $step['video']['embedUrl'] }}"
                        title="{{ $step['title'] }}"
                        class="h-full w-full"
                        loading="lazy"
                        referrerpolicy="strict-origin-when-cross-origin"
                        allow="accelerometer; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share"
                        allowfullscreen></iframe>
            </div>
        </div>
    @endif

    <p x-cloak x-show="autoDetected" class="mt-3 text-xs text-success">Ya lo vimos hecho en la plataforma.</p>

    <div class="mt-5 flex flex-wrap items-center gap-2">
        @if ($step['ctaUrl'])
            <a x-show="!isDone" href="{{ $step['ctaUrl'] }}"
               @if ($step['video']) target="_blank" rel="noopener noreferrer" @endif
               class="dui-btn dui-btn-primary dui-btn-sm">
                {{ $step['ctaLabel'] ?? ($step['video'] ? 'Ver en YouTube' : 'Hacerlo ahora') }}
            </a>
        @endif

        <template x-if="isDone">
            <button type="button" class="dui-btn dui-btn-ghost dui-btn-sm" :disabled="loading"
                    @click="mark('{{ route('pet.journey.steps.status', ['pet' => $pet, 'state' => $step['id']]) }}', 'pending')">
                Deshacer
            </button>
        </template>

        <template x-if="!isDone">
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" class="dui-btn dui-btn-success dui-btn-sm" :disabled="loading"
                        @click="mark('{{ route('pet.journey.steps.status', ['pet' => $pet, 'state' => $step['id']]) }}', 'done')">
                    Ya lo hice
                </button>
                <button type="button" class="dui-btn dui-btn-ghost dui-btn-sm" :disabled="loading"
                        @click="mark('{{ route('pet.journey.steps.status', ['pet' => $pet, 'state' => $step['id']]) }}', 'snoozed')">
                    Más adelante
                </button>
                <button type="button" class="dui-btn dui-btn-ghost dui-btn-sm" :disabled="loading"
                        @click="mark('{{ route('pet.journey.steps.status', ['pet' => $pet, 'state' => $step['id']]) }}', 'skipped')">
                    No aplica
                </button>
            </div>
        </template>

        <span x-cloak x-show="loading" class="dui-loading dui-loading-spinner dui-loading-xs"></span>
    </div>

    {{-- Without JavaScript the buttons above do nothing, so keep a real form as the fallback. --}}
    <noscript>
        <form method="POST" action="{{ route('pet.journey.steps.status', ['pet' => $pet, 'state' => $step['id']]) }}" class="mt-4 flex flex-wrap gap-2">
            @csrf
            <button type="submit" name="status" value="done" class="dui-btn dui-btn-success dui-btn-sm">Ya lo hice</button>
            <button type="submit" name="status" value="snoozed" class="dui-btn dui-btn-ghost dui-btn-sm">Más adelante</button>
            <button type="submit" name="status" value="skipped" class="dui-btn dui-btn-ghost dui-btn-sm">No aplica</button>
        </form>
    </noscript>
</article>
