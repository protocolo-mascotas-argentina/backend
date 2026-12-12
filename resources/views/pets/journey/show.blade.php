@extends('layouts.landing')

@section('title', "Recorrido de {$pet->name}")

@push('head')
    <link rel="preconnect" href="https://fonts.bunny.net" crossorigin>
    <link href="https://fonts.bunny.net/css?family=patrick-hand:400&display=swap" rel="stylesheet">

    <style @cspNonce>
        /*
            The recorrido reads like a note someone wrote for this family rather
            than a screen the platform generated. Only the prose changes: buttons,
            badges and numbers keep the interface font so they stay scannable.

            Handwriting faces run small, so the note is nudged up a little to hold
            the same reading size as the rest of the page.
        */
        .journey-note {
            font-size: 1.08em;
            line-height: 1.75;
        }

        html[data-journey-font="hand"] .journey-note {
            font-family: 'Patrick Hand', ui-rounded, 'Segoe UI', system-ui, sans-serif;
            font-size: 1.34em;
            line-height: 1.6;
            letter-spacing: 0.015em;
        }
    </style>

    <script @cspNonce>
        /* Applied before first paint so the page never flashes the wrong font. */
        (function () {
            try {
                var stored = window.localStorage.getItem('mm.journey.font');
                document.documentElement.dataset.journeyFont = stored === 'plain' ? 'plain' : 'hand';
            } catch (error) {
                document.documentElement.dataset.journeyFont = 'hand';
            }
        })();
    </script>
@endpush

@section('content')

@include('landing.header')

<div class="bg-base-100 py-8 sm:py-12">
    <div class="mx-auto flex max-w-3xl flex-col gap-10 px-5 py-4 sm:px-6 lg:px-8"
         x-data="petJourney({
             percent: {{ $journey['percent'] }},
             done: {{ $journey['done'] }},
             total: {{ $journey['total'] }},
             nextStepId: {{ $journey['nextStep']['id'] ?? 'null' }},
         })">

        <div class="text-center">
            <p class="text-sm uppercase tracking-wide text-base-content/60">Caso MMN {{ $pet->id }}</p>
            <h1 class="journey-note mt-1 text-4xl font-bold text-base-content sm:text-5xl">Recorrido de {{ $pet->name ?? 'S/N' }}</h1>
            <p class="journey-note mx-auto mt-4 max-w-2xl text-base-content/70">
                Estos son los pasos que más ayudan, en el orden que conviene hacerlos.
                No hace falta hacerlos todos hoy: marcá lo que ya hiciste y seguí por el que viene.
            </p>

            <label class="mt-6 inline-flex cursor-pointer items-center gap-2 text-sm text-base-content/70">
                <input type="checkbox" class="dui-toggle dui-toggle-sm"
                       :checked="!handwritten"
                       @change="setFont($event.target.checked ? 'plain' : 'hand')"
                       aria-label="Usar una tipografía más fácil de leer">
                <span x-text="handwritten ? 'Letra manuscrita' : 'Letra común'">Letra manuscrita</span>
            </label>
        </div>

        <div x-cloak x-show="flash" x-transition class="dui-alert dui-alert-success">
            <span x-text="flash"></span>
        </div>
        <div x-cloak x-show="error" x-transition class="dui-alert dui-alert-error">
            <span x-text="error"></span>
        </div>

        @if ($errors->any())
            <div class="dui-alert dui-alert-error">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        @endif

        <div class="dui-stats dui-stats-vertical sm:dui-stats-horizontal w-full border border-base-300">
            <div class="dui-stat">
                <div class="dui-stat-title">Pasos completados</div>
                <div class="dui-stat-value text-success" x-text="done">{{ $journey['done'] }}</div>
                <div class="dui-stat-desc">de <span x-text="total">{{ $journey['total'] }}</span> que te propusimos</div>
            </div>
            <div class="dui-stat">
                <div class="dui-stat-title">Tu avance</div>
                <div class="dui-stat-value" x-text="percent + '%'">{{ $journey['percent'] }}%</div>
                <div class="dui-stat-desc">
                    <progress class="dui-progress dui-progress-primary mt-1 w-full"
                              :value="percent" max="100" value="{{ $journey['percent'] }}"></progress>
                </div>
            </div>
            <div class="dui-stat">
                <div class="dui-stat-title">Etapa</div>
                <div class="dui-stat-value text-base">
                    <span class="dui-badge {{ $journey['currentPhase']?->accent() ?? 'dui-badge-success' }}"
                          x-text="phaseLabel">{{ $journey['currentPhase']?->label() ?? 'Completo' }}</span>
                </div>
                <div class="dui-stat-desc whitespace-normal" x-text="phaseTagline">{{ $journey['currentPhase']?->tagline() ?? 'Completaste todo lo que teníamos para vos.' }}</div>
            </div>
        </div>

        <div x-show="nextStepId !== null" x-cloak class="dui-card border border-primary/40 bg-primary/10 p-6 sm:p-8">
            <p class="text-sm uppercase tracking-wide text-base-content/60">El paso que sigue</p>
            <h2 class="journey-note mt-2 text-2xl font-bold text-base-content" x-text="nextStepTitle">{{ $journey['nextStep']['title'] ?? '' }}</h2>
            <p class="journey-note mt-3 text-base-content/80" x-text="nextStepBody">{{ $journey['nextStep']['body'] ?? '' }}</p>
            <a x-show="nextStepCtaUrl" :href="nextStepCtaUrl" class="dui-btn dui-btn-primary mt-5 w-full sm:w-auto"
               href="{{ $journey['nextStep']['ctaUrl'] ?? '#' }}">
                <span x-text="nextStepCtaLabel">{{ $journey['nextStep']['ctaLabel'] ?? 'Hacerlo ahora' }}</span>
            </a>
        </div>

        <div x-show="nextStepId === null" x-cloak class="dui-card border border-success/40 bg-success/10 p-6 text-center sm:p-8">
            <p class="journey-note font-bold text-base-content">Completaste todos los pasos que teníamos para vos.</p>
            <p class="journey-note mt-1 text-sm text-base-content/70">Seguimos comparando cada mascota que se publica y te avisamos ante cualquier novedad.</p>
        </div>

        @foreach ($journey['phases'] as $group)
            <section class="flex flex-col gap-5">
                <div class="border-b border-base-300 pb-4">
                    <h2 class="flex flex-wrap items-center gap-2 text-lg font-bold text-base-content">
                        <span class="dui-badge dui-badge-lg {{ $group['phase']->accent() }}">{{ $group['phase']->label() }}</span>
                    </h2>
                    <p class="journey-note mt-3 text-base-content/70">{{ $group['phase']->tagline() }}</p>
                </div>

                @foreach ($group['steps'] as $step)
                    <x-pet.journey.step :pet="$pet" :step="$step" />
                @endforeach
            </section>
        @endforeach

        <div class="pb-4 text-center">
            <a href="{{ route('pet.followup', $pet) }}" class="dui-btn dui-btn-neutral dui-btn-outline">
                Volver al seguimiento del caso
            </a>
        </div>
    </div>
</div>

<script @cspNonce>
    function petJourney(config) {
        return {
            percent: config.percent ?? 0,
            done: config.done ?? 0,
            total: config.total ?? 0,
            nextStepId: config.nextStepId ?? null,
            nextStepTitle: '',
            nextStepBody: '',
            nextStepCtaUrl: '',
            nextStepCtaLabel: '',
            phaseLabel: '',
            phaseTagline: '',
            flash: '',
            error: '',
            handwritten: document.documentElement.dataset.journeyFont !== 'plain',
            setFont(mode) {
                this.handwritten = mode === 'hand';
                document.documentElement.dataset.journeyFont = mode;

                try {
                    window.localStorage.setItem('mm.journey.font', mode);
                } catch (error) {
                    /* A browser with storage disabled just loses the preference. */
                }
            },
            applyProgress(data) {
                this.percent = data.percent ?? this.percent;
                this.done = data.done ?? this.done;
                this.total = data.total ?? this.total;
                this.nextStepId = data.next_step_id ?? null;
                this.nextStepTitle = data.next_step_title ?? '';
                this.nextStepBody = data.next_step_body ?? '';
                this.nextStepCtaUrl = data.next_step_cta_url ?? '';
                this.nextStepCtaLabel = data.next_step_cta_label ?? 'Hacerlo ahora';
                this.phaseLabel = data.phase_label ?? 'Completo';
                this.phaseTagline = data.phase_tagline ?? 'Completaste todo lo que teníamos para vos.';
                this.flash = data.message ?? '';
                this.error = '';
            },
            fail(message) {
                this.error = message;
                this.flash = '';
            },
        };
    }

    function petJourneyStep(config) {
        return {
            status: config.status,
            statusLabel: config.statusLabel,
            isDone: config.isDone,
            isSnoozed: config.isSnoozed,
            autoDetected: config.autoDetected,
            loading: false,
            async mark(url, status) {
                if (this.loading) {
                    return;
                }

                this.loading = true;

                try {
                    const body = new FormData();
                    body.append('status', status);
                    body.append('_token', '{{ csrf_token() }}');

                    const response = await fetch(url, {
                        method: 'POST',
                        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        body,
                    });
                    const data = await response.json().catch(() => ({}));

                    if (!response.ok) {
                        this.fail(data.message ?? 'No se pudo guardar el cambio.');

                        return;
                    }

                    this.status = data.step.status;
                    this.statusLabel = data.step.statusLabel;
                    this.isDone = data.step.isDone;
                    this.isSnoozed = data.step.isSnoozed;
                    this.autoDetected = data.step.wasAutoDetected;
                    this.applyProgress(data);
                } catch (error) {
                    this.fail('No se pudo guardar el cambio. Revisá tu conexión.');
                } finally {
                    this.loading = false;
                }
            },
        };
    }
</script>
@endsection
