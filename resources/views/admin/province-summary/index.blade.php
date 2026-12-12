@extends('layouts.dashboard')

@section('title', 'MMN por provincia - Misión Mascota')

@section('heading', 'MMN por provincia')
@section('subheading', 'Cuántos casos hay en cada provincia, desde cuándo y en qué estado están')

@push('head')
    <style @cspNonce>
        .province-summary-print-header {
            display: none;
        }

        @media print {
            @page {
                size: A4 portrait;
                margin: 12mm;
            }

            html, body, main, .dui-drawer-content, .dui-card {
                background: #fff !important;
                color: #111 !important;
                box-shadow: none !important;
            }

            body > :not(.dui-drawer),
            .dui-drawer-side,
            .dui-drawer-toggle,
            .dui-drawer-content > :not(main),
            .province-summary-screen-only {
                display: none !important;
            }

            .dui-drawer {
                display: block !important;
            }

            .dui-drawer-content {
                min-height: 0 !important;
            }

            main {
                padding: 0 !important;
                font-size: 9pt;
            }

            main > div {
                max-width: none !important;
                gap: 8px !important;
            }

            .province-summary-print-header {
                display: flex;
                justify-content: space-between;
                align-items: baseline;
                gap: 12px;
                padding-bottom: 4px;
                border-bottom: 2px solid #111;
            }

            .province-summary-print-header h1 {
                font-size: 14pt;
                font-weight: 700;
            }

            .province-summary-print-header p {
                font-size: 8pt;
            }

            .province-summary-stats {
                grid-template-columns: repeat(4, minmax(0, 1fr)) !important;
                gap: 6px !important;
            }

            .province-summary-stats .dui-card {
                border: 1px solid #999 !important;
                border-radius: 4px !important;
            }

            .province-summary-stats .dui-card > div {
                padding: 4px 8px !important;
                gap: 0 !important;
            }

            .province-summary-stats .dui-card > div > span {
                display: none !important;
            }

            .province-summary-stats p {
                color: #111 !important;
            }

            .province-summary-stats p:first-child {
                font-size: 12pt !important;
            }

            .province-summary-stats p + p {
                font-size: 7.5pt !important;
            }

            .province-summary-card {
                border: none !important;
                border-radius: 0 !important;
            }

            .province-summary-card .overflow-x-auto {
                overflow: visible !important;
            }

            .province-summary-card h2 {
                font-size: 11pt !important;
                padding: 6px 0 2px !important;
            }

            .province-summary-card > div:first-child {
                padding: 0 !important;
            }

            .province-summary-card table {
                font-size: 8.5pt !important;
                width: 100%;
                border-collapse: collapse;
            }

            .province-summary-card th,
            .province-summary-card td {
                padding: 1px 6px !important;
                font-size: 8.5pt !important;
                line-height: 1.3 !important;
                color: #111 !important;
                background: none !important;
                border-bottom: 1px solid #ddd !important;
            }

            .province-summary-card .province-summary-type td:first-child {
                padding-left: 16px !important;
            }

            .province-summary-card .province-summary-subtotal td {
                font-weight: 600;
                border-top: 1px solid #999 !important;
            }

            .province-summary-card tfoot td {
                font-weight: 600;
                border-top: 1px solid #999 !important;
            }

            .province-summary-card .province-summary-grand-total td {
                font-weight: 700;
                border-top: 1.5px solid #111 !important;
            }

            .province-summary-card p {
                font-size: 7.5pt !important;
                padding: 2px 0 0 !important;
            }

            .province-summary-card thead th {
                font-weight: 700;
                border-bottom: 1.5px solid #111 !important;
            }

            .province-summary-card thead {
                display: table-header-group;
            }

            .province-summary-card tr {
                break-inside: avoid;
                page-break-inside: avoid;
            }

            .province-summary-card a {
                color: inherit !important;
                text-decoration: none !important;
            }

            .province-summary-card .dui-badge {
                background: none !important;
                border: none !important;
                color: inherit !important;
                padding: 0 !important;
                height: auto !important;
                font-size: inherit !important;
            }
        }
    </style>
@endpush

@section('content')
    @include('admin._flash')

    <div class="province-summary-print-header">
        <div>
            <h1>MMN por provincia</h1>
            <p>{{ $types[$type] }}@if ($pets !== null) · {{ $provinceLabel }}@endif</p>
        </div>
        <p>Generado el {{ now()->format('d/m/Y H:i') }}</p>
    </div>

    <div class="province-summary-screen-only flex flex-wrap gap-2">
        @foreach ($types as $key => $label)
            <a href="{{ route('admin.province-summary.index', array_filter(['tipo' => $key === 'all' ? null : $key, 'provincia' => $province])) }}"
               class="dui-btn dui-btn-sm {{ $type === $key ? 'dui-btn-primary' : 'dui-btn-ghost' }}">{{ $label }}</a>
        @endforeach
    </div>

    <div class="province-summary-stats grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-dashboard.stat
            :label="'MMN en '.number_format($totals['provinces']).' provincias'"
            :value="number_format($totals['total'])"
            :hint="($totals['first_reported_at']?->format('d/m/Y') ?? '—').' → '.($totals['latest_reported_at']?->format('d/m/Y') ?? '—')"
            icon="paw"
            tone="primary" />

        @isset($totals['by_type']['lost'])
            <x-dashboard.stat
                :label="$types['lost']"
                :value="number_format($totals['by_type']['lost']['total'])"
                :hint="number_format($totals['by_type']['lost']['active']).' activos · '.number_format($totals['by_type']['lost']['reunited']).' reunidos'"
                icon="search"
                tone="error" />
        @endisset

        @isset($totals['by_type']['found'])
            <x-dashboard.stat
                :label="$types['found']"
                :value="number_format($totals['by_type']['found']['total'])"
                :hint="number_format($totals['by_type']['found']['active']).' activos · '.number_format($totals['by_type']['found']['reunited']).' reunidos'"
                icon="heart"
                tone="success" />
        @endisset

        @isset($totals['by_type']['seen'])
            <x-dashboard.stat
                :label="$types['seen']"
                :value="number_format($totals['by_type']['seen']['total'])"
                :hint="number_format($totals['by_type']['seen']['active']).' activos · '.number_format($totals['by_type']['seen']['reunited']).' reunidos'"
                icon="eye"
                tone="info" />
        @endisset
    </div>

    <div class="province-summary-card dui-card border border-base-300 bg-base-100 shadow-sm">
        <div class="overflow-x-auto">
            <table class="dui-table dui-table-sm">
                <thead>
                    <tr>
                        <th>Provincia</th>
                        <th class="text-right">MMN</th>
                        <th>Primero</th>
                        <th>Último</th>
                        <th class="text-right">Activos</th>
                        <th class="text-right">Reunidos</th>
                        <th class="text-right" title="Expirados, fallecidos, adoptados, desistidos y no contactables">Otros</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($summary as $row)
                        <tr class="province-summary-subtotal hover border-t border-base-300 {{ $province === $row['key'] ? 'bg-base-200' : '' }}">
                            <td class="font-semibold">
                                <a href="{{ route('admin.province-summary.index', array_filter(['tipo' => $type === 'all' ? null : $type, 'provincia' => $row['key']])) }}" class="dui-link dui-link-hover">
                                    {{ $row['province'] ?? 'Sin provincia' }}
                                </a>
                            </td>
                            @include('admin.province-summary._figures', ['figures' => $row, 'strong' => true])
                        </tr>
                        @if ($type === 'all')
                            @foreach ($row['by_type'] as $postType => $figures)
                                <tr class="province-summary-type text-base-content/70">
                                    <td class="pl-8">{{ $types[$postType] }}</td>
                                    @include('admin.province-summary._figures', ['figures' => $figures, 'strong' => false])
                                </tr>
                            @endforeach
                        @endif
                    @empty
                        <tr>
                            <td colspan="7">
                                <x-dashboard.empty
                                    icon="paw"
                                    title="Sin casos"
                                    description="Todavía no hay publicaciones de este tipo." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($summary->isNotEmpty())
                    <tfoot class="province-summary-totals text-base-content">
                        @if ($type === 'all')
                            @foreach ($totals['by_type'] as $postType => $figures)
                                <tr>
                                    <td>Total {{ mb_strtolower($types[$postType]) }}</td>
                                    @include('admin.province-summary._figures', ['figures' => $figures, 'strong' => false])
                                </tr>
                            @endforeach
                        @endif
                        <tr class="province-summary-grand-total border-t-2 border-base-content/30">
                            <td class="font-bold">Total{{ $type === 'all' ? '' : ' '.mb_strtolower($types[$type]) }}</td>
                            @include('admin.province-summary._figures', ['figures' => $totals, 'strong' => true])
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
        @if ($type === 'all')
            <p class="px-4 pb-3 pt-1 text-xs text-base-content/60">Cada mascota cuenta una sola vez, por su publicación principal: perdido antes que encontrado, encontrado antes que avistado.</p>
        @endif
    </div>

    @if ($pets !== null)
        <div class="province-summary-card dui-card border border-base-300 bg-base-100 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-2 p-4">
                <h2 class="text-lg font-semibold">{{ $provinceLabel }} · {{ number_format($pets->total()) }} MMN</h2>
                <a href="{{ route('admin.province-summary.index', array_filter(['tipo' => $type === 'all' ? null : $type])) }}" class="province-summary-screen-only dui-btn dui-btn-ghost dui-btn-sm">Cerrar listado</a>
            </div>
            <div class="overflow-x-auto">
                <table class="dui-table dui-table-sm">
                    <thead>
                        <tr>
                            <th>MMN</th>
                            <th>Nombre</th>
                            <th>Tipo</th>
                            <th>Localidad</th>
                            <th>Fecha</th>
                            <th>Estado</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($pets as $pet)
                            <tr class="hover">
                                <td class="whitespace-nowrap font-mono">
                                    <a href="{{ route('admin.pets.edit', $pet->pet_id) }}" class="dui-link dui-link-hover">{{ $pet->reference }}</a>
                                </td>
                                <td>{{ $pet->pet_name ?: '—' }}</td>
                                <td>{{ $pet->type_label }}</td>
                                <td>{{ $pet->city ?: '—' }}</td>
                                <td class="whitespace-nowrap">{{ $pet->reported_at?->format('d/m/Y') ?? '—' }}</td>
                                <td><span class="dui-badge dui-badge-sm {{ $pet->status_badge }}">{{ $pet->status_label }}</span></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6">
                                    <x-dashboard.empty
                                        icon="paw"
                                        title="Sin casos"
                                        description="No hay MMN en esta provincia para el tipo elegido." />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($pets->hasPages())
                <div class="province-summary-screen-only p-4">{{ $pets->links() }}</div>
            @endif
        </div>
    @endif
@endsection
