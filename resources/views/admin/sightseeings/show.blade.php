@extends('layouts.dashboard')

@section('title', 'Detalle de '.($type === 'comparisons' ? 'comparación' : 'avistaje').' '.$item->reference().' - Misión Mascota')

@section('heading', ($type === 'comparisons' ? 'Comparación' : 'Avistaje').' '.$item->reference())
@section('subheading', 'Score '.$item->score.'/'.$maxScore.' · votos '.$item->votes_balance.' · algoritmo v'.$item->version)

@section('content')
    @include('admin._flash')

    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('admin.sightseeings.index', ['type' => $type]) }}" class="dui-btn dui-btn-ghost dui-btn-sm">
            ← Volver al listado
        </a>

        <x-review-lists.add-to-list :pair="$item" />

        @can('manage posts')
            <form id="delete-sightseeing-form" method="POST"
                  action="{{ route('admin.sightseeings.destroy', ['id' => $item->id, 'type' => $type]) }}">
                @csrf
                @method('delete')
                <button type="button" data-delete-sightseeing="true" class="dui-btn dui-btn-error dui-btn-sm">
                    {{ $type === 'comparisons' ? 'Eliminar comparación' : 'Eliminar avistaje' }}
                </button>
            </form>
        @endcan
    </div>

    <x-dashboard.panel title="Coincidencia" :subtitle="'El umbral vigente para mostrar un match es '.$matchThreshold.'%'">
        <div class="flex flex-col gap-2">
            <div class="flex items-center justify-between">
                <span class="text-sm text-base-content/60">Porcentaje de coincidencia</span>
                <span @class([
                    'dui-badge dui-badge-sm font-bold',
                    'dui-badge-success' => $matchTone === 'success',
                    'dui-badge-warning' => $matchTone === 'warning',
                    'dui-badge-error' => $matchTone === 'error',
                ])>{{ $item->match }}%</span>
            </div>

            <div class="relative h-4 w-full rounded-full bg-base-200">
                <div @class([
                    'h-4 rounded-full',
                    'bg-success' => $matchTone === 'success',
                    'bg-warning' => $matchTone === 'warning',
                    'bg-error' => $matchTone === 'error',
                ]) style="width: {{ $item->match }}%"></div>

                <div class="absolute top-0 h-4 border-r-2 border-dashed border-base-content/40"
                     style="left: {{ $matchThreshold }}%" title="Umbral: {{ $matchThreshold }}%"></div>
            </div>

            <p class="text-right text-xs text-base-content/40">Umbral: {{ $matchThreshold }}%</p>
        </div>
    </x-dashboard.panel>

    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
        <x-admin.comparison-side :side="$lostSide" tone="error" />
        <x-admin.comparison-side :side="$otherSide" tone="info" />
    </div>

    <x-dashboard.panel title="Metadata de procesamiento">
        <dl class="grid grid-cols-2 gap-4 text-sm sm:grid-cols-3 lg:grid-cols-6">
            <div>
                <dt class="text-base-content/50">Score</dt>
                <dd class="font-medium">{{ $item->score }} / {{ $maxScore }}</dd>
            </div>
            <div>
                <dt class="text-base-content/50">Match</dt>
                <dd class="font-medium">{{ $item->match }}%</dd>
            </div>
            <div>
                <dt class="text-base-content/50">Distancia</dt>
                <dd class="font-medium">{{ $item->distance !== null ? $item->distance.' km' : '—' }}</dd>
            </div>
            <div>
                <dt class="text-base-content/50">Balance de votos</dt>
                <dd @class([
                    'font-medium',
                    'text-success' => $item->votes_balance > 0,
                    'text-error' => $item->votes_balance < 0,
                ])>{{ $item->votes_balance > 0 ? '+' : '' }}{{ $item->votes_balance }}</dd>
            </div>
            <div>
                <dt class="text-base-content/50">Versión</dt>
                <dd class="font-medium">v{{ $item->version }}</dd>
            </div>
            <div>
                <dt class="text-base-content/50">Creado</dt>
                <dd class="font-medium">{{ $item->created_at->format('d/m/Y H:i') }}</dd>
            </div>
        </dl>

        @if ($type === 'comparisons' && $item->notification_sent_at)
            <div class="mt-4 border-t border-base-300 pt-4 text-sm">
                <span class="text-base-content/50">Notificación enviada:</span>
                <span class="font-medium">{{ $item->notification_sent_at->format('d/m/Y H:i') }}</span>
            </div>
        @endif
    </x-dashboard.panel>

    <div class="text-center">
        <a href="{{ $publicUrl }}" target="_blank" rel="noopener" class="text-sm text-primary hover:underline">
            Ver página pública →
        </a>
    </div>
@endsection

@push('scripts')
    <script @cspNonce>
        document.querySelectorAll('[data-delete-sightseeing="true"]').forEach((button) => {
            button.addEventListener('click', () => {
                Swal.fire({
                    title: '¿Eliminar registro?',
                    text: 'Esta acción no se puede deshacer.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Eliminar',
                    cancelButtonText: 'Cancelar',
                    confirmButtonColor: '#dc2626',
                }).then((result) => {
                    if (result.isConfirmed) {
                        document.getElementById('delete-sightseeing-form')?.submit();
                    }
                });
            });
        });
    </script>
@endpush
