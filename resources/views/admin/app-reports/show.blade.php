@extends('layouts.dashboard')

@section('title', 'Denuncia #'.$report->id.' - Misión Mascota')

@section('heading', 'Denuncia #'.$report->id.': '.$report->reason->label())
@section('subheading', 'Recibida '.$report->created_at->diffForHumans().'. El caso se ve como lo vio quien lo denunció.')

@section('content')
    @include('admin._flash')

    <div>
        <a href="{{ route('admin.app-reports.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">← Volver a la lista</a>
    </div>

    <x-dashboard.panel title="El caso">
        @if ($report->purged_at)
            <p class="text-sm text-base-content/60">El contenido se borró {{ $report->purged_at->diffForHumans() }}, 30 días después de revisarlo.</p>
        @else
            @if ($report->photos)
                <div class="mb-4 flex flex-wrap gap-3">
                    @foreach ($report->photos as $i => $photo)
                        <figure class="w-40">
                            <img src="{{ route('admin.app-reports.photo', [$report, $i]) }}" alt="Foto {{ $i + 1 }}" class="w-40 rounded-lg border border-base-300">
                            <figcaption class="mt-1 break-all font-mono text-xs text-base-content/50">{{ $photo['digest'] }}</figcaption>
                        </figure>
                    @endforeach
                </div>
            @endif
            <dl class="grid grid-cols-1 gap-x-4 gap-y-3 text-sm sm:grid-cols-2">
                @foreach ($report->document ?? [] as $field => $value)
                    @continue(in_array($field, ['au'], true))
                    <div>
                        <dt class="text-xs font-medium uppercase tracking-wide text-base-content/50">{{ $field }}</dt>
                        <dd class="mt-0.5 break-words">{{ is_array($value) ? implode(', ', array_map(fn ($v) => is_scalar($v) ? (string) $v : json_encode($v), $value)) : (is_bool($value) ? ($value ? 'sí' : 'no') : $value) }}</dd>
                    </div>
                @endforeach
            </dl>
        @endif
    </x-dashboard.panel>

    <x-dashboard.panel title="Quién y por qué">
        <dl class="grid grid-cols-1 gap-x-4 gap-y-3 text-sm sm:grid-cols-2">
            <div><dt class="text-xs uppercase text-base-content/50">Clave del autor</dt><dd class="break-all font-mono">{{ $report->author_key }}</dd></div>
            <div><dt class="text-xs uppercase text-base-content/50">Clave de quien denuncia</dt><dd class="break-all font-mono">{{ $report->reporter_key }}</dd></div>
            <div><dt class="text-xs uppercase text-base-content/50">Versión del caso</dt><dd>{{ $report->case_version }}</dd></div>
            <div><dt class="text-xs uppercase text-base-content/50">Nota</dt><dd>{{ $report->note ?: '—' }}</dd></div>
            <div><dt class="text-xs uppercase text-base-content/50">Otras denuncias de este caso</dt><dd>{{ $sameCase->count() }}</dd></div>
            <div><dt class="text-xs uppercase text-base-content/50">Denuncias de otros casos de esta clave</dt><dd>{{ $sameAuthor }}</dd></div>
        </dl>
        @if ($tombstones->isNotEmpty())
            <p class="mt-3 text-sm"><strong>Ya se quitó contenido de esta clave:</strong>
                @foreach ($tombstones as $t){{ $t->kind->label() }} ({{ $t->created_at->format('d/m/Y') }})@if (! $loop->last), @endif @endforeach
            </p>
        @endif
    </x-dashboard.panel>

    @if (! $report->resolved_at)
        <x-dashboard.panel title="Decidir" subtitle="Quitar no se puede deshacer: cada teléfono lo borra y lo rechaza cuando se entera, por internet o por otro teléfono.">
            @unless ($keyUsable)
                <p class="mb-3 text-sm text-warning">La clave de moderación no está lista: solo se puede descartar.</p>
            @endunless
            <div class="flex flex-wrap gap-2">
                <form method="POST" action="{{ route('admin.app-reports.remove', $report) }}" data-confirm="¿Quitar este caso de todos los teléfonos?">
                    @csrf
                    <input type="hidden" name="kind" value="c">
                    <button class="dui-btn dui-btn-warning dui-btn-sm" @disabled(! $keyUsable)>Quitar este caso</button>
                </form>
                @foreach ($report->photos ?? [] as $i => $photo)
                    <form method="POST" action="{{ route('admin.app-reports.remove', $report) }}" data-confirm="¿Quitar todos los casos que muestren esta foto, de cualquier clave?">
                        @csrf
                        <input type="hidden" name="kind" value="p">
                        <input type="hidden" name="digest" value="{{ $photo['digest'] }}">
                        <button class="dui-btn dui-btn-warning dui-btn-sm" @disabled(! $keyUsable)>Quitar la foto {{ $i + 1 }} en todas sus copias</button>
                    </form>
                @endforeach
                <form method="POST" action="{{ route('admin.app-reports.remove', $report) }}" data-confirm="¿Quitar todo lo que publicó esta clave, de todos los teléfonos?">
                    @csrf
                    <input type="hidden" name="kind" value="a">
                    <button class="dui-btn dui-btn-error dui-btn-sm" @disabled(! $keyUsable)>Quitar todo lo de esta clave</button>
                </form>
                <form method="POST" action="{{ route('admin.app-reports.dismiss', $report) }}">
                    @csrf
                    <button class="dui-btn dui-btn-ghost dui-btn-sm">Descartar</button>
                </form>
            </div>
            <p class="mt-3 text-sm text-base-content/60">Si la foto muestra abuso sexual infantil, no la descartes: avisá a quien coordina el equipo para hacer la denuncia ante las autoridades.</p>
        </x-dashboard.panel>
    @else
        <x-dashboard.panel title="Revisada">
            <p class="text-sm">{{ $report->resolution }} · {{ $report->resolved_at->format('d/m/Y H:i') }}{{ $report->resolver ? ' · '.$report->resolver->name : '' }}</p>
        </x-dashboard.panel>
    @endif
@endsection
