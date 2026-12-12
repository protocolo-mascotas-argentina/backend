@extends('layouts.dashboard')

@section('title', 'Denuncias de la app - Misión Mascota')

@section('heading', 'Denuncias de la app')
@section('subheading', 'Casos que alguien recibió en la app y denunció. Lo que se quita desaparece de todos los teléfonos y no se puede deshacer.')

@section('content')
    @include('admin._flash')

    @unless ($keyUsable)
        <div class="dui-alert dui-alert-warning">
            La clave de moderación no está configurada o su certificado venció: se pueden revisar denuncias pero no quitar nada.
            Ver <code>php artisan app:mobile-moderation-key</code>.
        </div>
    @endunless

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-dashboard.stat label="Por revisar" :value="$openCount" icon="inbox" :tone="$openCount ? 'warning' : 'success'" />
        <x-dashboard.stat label="Quitados" :value="$tombstones" hint="Casos, fotos y claves" icon="warning" tone="info" />
    </div>

    <div class="flex gap-2">
        <a href="{{ route('admin.app-reports.index') }}" @class(['dui-btn dui-btn-sm', 'dui-btn-primary' => $open])>Por revisar</a>
        <a href="{{ route('admin.app-reports.index', ['estado' => 'revisadas']) }}" @class(['dui-btn dui-btn-sm', 'dui-btn-primary' => ! $open])>Revisadas</a>
    </div>

    <x-dashboard.panel>
        @forelse ($reports as $report)
            <a href="{{ route('admin.app-reports.show', $report) }}" class="flex items-center justify-between gap-4 border-b border-base-200 py-3 last:border-0 hover:bg-base-200/40">
                <div>
                    <p class="font-medium">{{ $report->reason->label() }}</p>
                    <p class="text-sm text-base-content/60">
                        Caso <span class="font-mono">{{ $report->case_id }}</span> · autor <span class="font-mono">{{ substr($report->author_key, 0, 10) }}…</span>
                        @if (($perCase[$report->case_id] ?? 1) > 1) · <strong>{{ $perCase[$report->case_id] }} denuncias</strong> @endif
                    </p>
                </div>
                <div class="text-right text-sm text-base-content/60">
                    {{ $report->created_at->diffForHumans() }}
                    @if ($report->resolution)<br><span class="font-mono">{{ $report->resolution }}</span>@endif
                </div>
            </a>
        @empty
            <x-dashboard.empty title="Nada por acá" />
        @endforelse

        <div class="mt-4">{{ $reports->links() }}</div>
    </x-dashboard.panel>
@endsection
