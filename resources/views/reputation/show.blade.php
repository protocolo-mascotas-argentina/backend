@extends('layouts.landing')

@section('title', 'Mi confianza')

@section('content')

@include('landing.header')

<div class="mx-auto w-full max-w-3xl px-4 py-6 sm:py-10">

    <header>
        <p class="text-xs font-semibold uppercase tracking-widest text-base-content/60">Mi cuenta</p>
        <h1 class="mt-1 text-2xl font-bold text-base-content sm:text-3xl">Mi confianza</h1>
        <p class="mt-2 max-w-2xl text-sm text-base-content/70 sm:text-base">
            Al lado de tu nombre puede aparecer una huellita. No es un puntaje: es una señal aproximada de cuánto colaboraste y de si otras personas lo confirmaron.
        </p>
    </header>

    <section class="mt-6 flex items-center gap-4 rounded-xl border border-base-300 bg-base-100 p-5" data-reputation-current="{{ $level->value }}">
        @if ($level->isPublic() || $isRestricted)
            <x-reputation.badge :level="$level" :staff="true" size="lg" />
        @else
            <span class="inline-flex h-12 w-12 items-center justify-center rounded-full bg-base-200 text-2xl text-base-content/40" aria-hidden="true">🐾</span>
        @endif
        <div>
            <p class="text-lg font-semibold">{{ $level->title() }}</p>
            <p class="text-sm text-base-content/70">{{ $level->explanation() }}</p>
            @if ($isRestricted)
                <p class="mt-1 text-xs text-base-content/60">Solo vos y el equipo ven esto. Para el resto, tu cuenta se ve como cualquier otra.</p>
            @endif
        </div>
    </section>

    @if ($isRestricted)
        <section class="mt-6 rounded-xl border border-error/40 bg-error/5 p-5" data-reputation-restricted>
            <h2 class="font-semibold">Qué no podés hacer por ahora</h2>
            <ul class="mt-2 list-disc pl-5 text-sm">
                @foreach ($restrictions as $restriction)
                    <li>{{ $restriction->label() }}</li>
                @endforeach
            </ul>
            <p class="mt-3 text-sm text-base-content/70">Tus publicaciones y las conversaciones que ya tenés siguen funcionando.</p>
            <a href="{{ route('inbox.team') }}" class="dui-btn dui-btn-sm dui-btn-primary mt-4">Pedir una revisión al equipo</a>
        </section>
    @endif

    @if ($negatives !== [])
        <section class="mt-6">
            <h2 class="font-semibold">Lo que te resta</h2>
            <ul class="mt-2 flex flex-col gap-2">
                @foreach ($negatives as $negative)
                    <li class="rounded-lg border border-base-300 bg-base-100 px-4 py-3 text-sm">
                        {{ $negative['description'] }}
                        <span class="block text-xs text-base-content/60">{{ $negative['date']->format('d/m/Y') }}</span>
                    </li>
                @endforeach
            </ul>
            @if (! $isRestricted)
                <p class="mt-2 text-xs text-base-content/60">
                    Si creés que es un error, <a href="{{ route('inbox.team') }}" class="dui-link">escribile al equipo</a>.
                </p>
            @endif
        </section>
    @endif

    @if ($next !== null && $steps !== [])
        <section class="mt-6">
            <h2 class="font-semibold">
                @if ($isRestricted)
                    Cómo salir de las restricciones
                @else
                    Cómo llegar a «{{ $next->title() }}»
                @endif
            </h2>
            <ul class="mt-2 flex flex-col gap-2">
                @foreach ($steps as $step)
                    <li class="flex items-start gap-3 rounded-lg border border-base-300 bg-base-100 px-4 py-3 text-sm">
                        <span @class(['mt-0.5 shrink-0', 'text-success' => $step['done'], 'text-base-content/40' => ! $step['done']]) aria-hidden="true">{{ $step['done'] ? '✓' : '○' }}</span>
                        <span>{{ $step['label'] }}</span>
                        <span class="sr-only">{{ $step['done'] ? 'Cumplido' : 'Pendiente' }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <section class="mt-6">
        <h2 class="font-semibold">Lo que suma</h2>
        @if ($positives === [])
            <p class="mt-2 text-sm text-base-content/70">Todavía no hay colaboraciones registradas. Cada aviso, avistaje o voto que ayude a otra familia cuenta.</p>
        @else
            <ul class="mt-2 flex flex-col gap-2">
                @foreach ($positives as $positive)
                    <li class="flex items-center justify-between gap-3 rounded-lg border border-base-300 bg-base-100 px-4 py-3 text-sm">
                        <span>{{ $positive['label'] }} @if ($positive['count'] > 1)<span class="text-base-content/60">· {{ $positive['count'] }} veces</span>@endif</span>
                        <span class="shrink-0 text-xs text-base-content/60">{{ $positive['last']->format('d/m/Y') }}</span>
                    </li>
                @endforeach
            </ul>
            <p class="mt-2 text-xs text-base-content/60">Las colaboraciones dejan de contar con el tiempo, así que la huella refleja lo que hiciste en los últimos dos años.</p>
        @endif
    </section>

    <section class="mt-8 rounded-xl bg-base-200 p-5">
        <h2 class="font-semibold">Las huellas</h2>
        <ul class="mt-3 flex flex-col gap-3">
            @foreach ($ladder as $rung)
                <li class="flex items-center gap-3 text-sm">
                    <x-reputation.badge :level="$rung" size="md" />
                    <span><strong>{{ $rung->title() }}.</strong> {{ $rung->explanation() }}</span>
                </li>
            @endforeach
        </ul>
        <p class="mt-4 text-xs text-base-content/60">Una huella no es una garantía sobre la persona. Nunca pagues por adelantado ni entregues una mascota sin verificar.</p>
    </section>
</div>
@endsection
