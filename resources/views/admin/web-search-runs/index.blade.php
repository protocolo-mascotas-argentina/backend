@extends('layouts.dashboard')

@section('title', 'Ejecuciones de búsqueda web - Misión Mascota')

@section('heading', 'Ejecuciones de búsqueda web')
@section('subheading', 'Cada búsqueda que corrió el programador, y las que se forzaron a mano')

@section('content')
    @include('admin._flash')

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-dashboard.stat
            label="Costo total IA"
            :value="$costs['currency'].' '.number_format($costs['total_cost'], 4)"
            hint="Estimado según tarifas configuradas"
            icon="chart"
            tone="primary" />

        <x-dashboard.stat
            label="Costo Tavily (web)"
            :value="$costs['currency'].' '.number_format($costs['web_search_cost'], 4)"
            :hint="number_format($costs['total_credits']).' créditos'"
            icon="search"
            tone="info" />

        @foreach ($costs['by_context'] as $context)
            <x-dashboard.stat
                :label="$context['label']"
                :value="$costs['currency'].' '.number_format($context['cost'], 4)"
                :hint="number_format($context['tokens']).' tokens'"
                icon="sparkles"
                tone="secondary" />
        @endforeach
    </div>

    <div class="dui-card border border-base-300 bg-base-100 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-3 p-4 sm:p-5">
            <div class="flex flex-wrap gap-2">
                @foreach (['' => 'Todas', 'completed' => 'Completadas', 'failed' => 'Fallidas', 'running' => 'En curso'] as $value => $label)
                    <a href="{{ route('admin.web-search-runs.index', array_filter(['status' => $value, 'per_page' => $perPage])) }}"
                       @class([
                           'dui-btn dui-btn-xs',
                           'dui-btn-primary' => ($status->value ?? '') === $value,
                           'dui-btn-ghost' => ($status->value ?? '') !== $value,
                       ])>
                        {{ $label }}
                        <span class="opacity-70">({{ number_format($stats[$value ?: 'all']) }})</span>
                    </a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('admin.web-search-runs.index') }}" class="flex items-center gap-2">
                <input type="hidden" name="status" value="{{ $status->value ?? '' }}">
                <select name="per_page" data-autosubmit
                        class="dui-select dui-select-bordered dui-select-sm bg-base-100 leading-none">
                    @foreach ($perPageOptions as $option)
                        <option value="{{ $option }}" @selected($perPage === $option)>{{ $option }} por página</option>
                    @endforeach
                </select>
            </form>
        </div>
    </div>

    <div class="dui-card border border-base-300 bg-base-100 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-base-300 px-4 py-3 sm:px-5">
            <p class="text-sm text-base-content/60">{{ number_format($runs->total(), 0, ',', '.') }} ejecuciones</p>
            @if ($runs->hasPages())
                <p class="text-xs text-base-content/40">Página {{ $runs->currentPage() }} de {{ $runs->lastPage() }}</p>
            @endif
        </div>

        <div class="overflow-x-auto">
            <table class="dui-table dui-table-sm">
                <thead>
                    <tr>
                        <th>Mascota</th>
                        <th>Estado</th>
                        <th class="hidden lg:table-cell">Origen</th>
                        <th class="hidden sm:table-cell">Candidatos</th>
                        <th class="hidden md:table-cell">Costo</th>
                        <th class="hidden sm:table-cell">Iniciada</th>
                        <th class="hidden xl:table-cell">Duración</th>
                        <th class="text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($runs as $run)
                        <tr class="hover">
                            <td>
                                @if ($run->pet)
                                    <a href="{{ route('pet.profile', $run->pet->id) }}" class="font-medium text-primary hover:underline">
                                        {{ $run->pet->name ?: 'Sin nombre' }} — MMN{{ $run->pet->id }}
                                    </a>
                                @else
                                    <span class="text-base-content/40">{{ class_basename($run->post_type) }} #{{ $run->post_id }}</span>
                                @endif
                            </td>

                            <td>
                                <x-ui.web-search-run-status-badge :status="$run->status" />
                                @if ($run->status === \App\Enums\WebSearchRunStatus::Failed && $run->error)
                                    <p class="max-w-xs truncate text-xs text-error" title="{{ $run->error }}">{{ $run->error }}</p>
                                @endif
                            </td>

                            <td class="hidden text-xs lg:table-cell">
                                @if ($run->source === 'manual')
                                    Manual @if ($run->triggeredBy)· {{ $run->triggeredBy->name }}@endif
                                @else
                                    <span class="text-base-content/50">Programada</span>
                                @endif
                            </td>

                            <td class="hidden font-mono text-xs sm:table-cell">{{ $run->candidates_found }}</td>

                            <td class="hidden text-xs md:table-cell">
                                @if ($run->usage_cost !== null)
                                    <p class="font-medium">{{ $costs['currency'] }} {{ number_format((float) $run->usage_cost, 4) }}</p>
                                    <p class="text-base-content/50"
                                       title="{{ number_format((int) $run->usage_prompt_tokens) }} prompt / {{ number_format((int) $run->usage_completion_tokens) }} respuesta">
                                        {{ number_format((int) $run->usage_prompt_tokens + (int) $run->usage_completion_tokens) }} tokens
                                        · {{ (int) $run->usage_credits }} créd.
                                    </p>
                                @else
                                    <span class="text-base-content/30">—</span>
                                @endif
                            </td>

                            <td class="hidden text-xs sm:table-cell" title="{{ $run->started_at?->format('Y-m-d H:i:s') }}">
                                {{ $run->started_at?->diffForHumans() }}
                            </td>

                            <td class="hidden text-xs xl:table-cell">
                                @if ($run->started_at && $run->finished_at)
                                    {{ $run->started_at->diffInSeconds($run->finished_at) }}s
                                @else
                                    <span class="text-base-content/30">—</span>
                                @endif
                            </td>

                            <td>
                                <div class="flex items-center justify-end">
                                    <a href="{{ route('admin.web-search-runs.show', $run) }}"
                                       class="dui-tooltip dui-tooltip-left dui-btn dui-btn-ghost dui-btn-xs dui-btn-square"
                                       data-tip="Ver detalle">
                                        <x-dashboard.icon name="eye" class="h-4 w-4" />
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <x-dashboard.empty
                                    icon="search"
                                    title="Sin ejecuciones"
                                    description="Todavía no se registró ninguna búsqueda con este filtro." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($runs->hasPages())
        <div>
            {{ $runs->links() }}
        </div>
    @endif
@endsection
