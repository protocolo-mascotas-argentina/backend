@extends('layouts.dashboard')

@section('title', 'Resumen de calcos - Misión Mascota')

@section('heading', 'Archivos de calcos')
@section('subheading', 'Cómo vienen los pedidos, los paquetes y las impresiones')

@section('content')
    @include('admin._flash')
    @include('admin.calcos._tabs')

    <div class="grid grid-cols-2 gap-2 text-center sm:grid-cols-4">
        <div class="rounded-lg bg-warning/10 p-3">
            <p class="text-lg font-semibold">{{ $requests['pending'] ?? 0 }}</p>
            <p class="text-xs text-base-content/60">pedidos pendientes</p>
        </div>
        <div class="rounded-lg bg-success/10 p-3">
            <p class="text-lg font-semibold">{{ $requests['approved'] ?? 0 }}</p>
            <p class="text-xs text-base-content/60">aprobados</p>
        </div>
        <div class="rounded-lg bg-base-200 p-3">
            <p class="text-lg font-semibold">{{ $packages['total'] }}</p>
            <p class="text-xs text-base-content/60">paquetes ({{ $packages['month'] }} este mes)</p>
        </div>
        <div class="rounded-lg bg-info/10 p-3">
            <p class="text-lg font-semibold">{{ $packages['downloads'] }}</p>
            <p class="text-xs text-base-content/60">descargas</p>
        </div>
        <div class="rounded-lg bg-base-200 p-3">
            <p class="text-lg font-semibold">{{ $packages['downloadable'] }}</p>
            <p class="text-xs text-base-content/60">descargables ahora</p>
        </div>
        <div class="rounded-lg bg-base-200 p-3">
            <p class="text-lg font-semibold">{{ $packages['never_downloaded'] }}</p>
            <p class="text-xs text-base-content/60">nunca descargados</p>
        </div>
        <div class="rounded-lg bg-error/10 p-3">
            <p class="text-lg font-semibold">{{ $packages['revoked'] }}</p>
            <p class="text-xs text-base-content/60">revocados</p>
        </div>
        <div class="rounded-lg bg-success/10 p-3">
            <p class="text-lg font-semibold">{{ $followups['printed_quantity'] }}</p>
            <p class="text-xs text-base-content/60">calcos impresas declaradas ({{ $followups['printed'] }} de {{ $followups['answered'] }} respuestas, {{ $followups['sent'] }} consultas)</p>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="rounded-xl border border-base-300 bg-base-100 p-5">
            <h2 class="font-semibold">Pedidos aprobados por provincia</h2>
            <table class="dui-table dui-table-sm mt-3">
                <thead><tr><th>Provincia</th><th class="text-right">Personas</th><th class="text-right">Cantidad estimada</th></tr></thead>
                <tbody>
                    @forelse($provinces as $row)
                        <tr><td>{{ $row->province }}</td><td class="text-right">{{ $row->people }}</td><td class="text-right">{{ number_format((int) $row->quantity, 0, ',', '.') }}</td></tr>
                    @empty
                        <tr><td colspan="3" class="text-center text-base-content/60">Todavía no hay pedidos aprobados.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="rounded-xl border border-base-300 bg-base-100 p-5">
            <h2 class="font-semibold">Dónde dicen que las pegaron</h2>
            <ul class="mt-3 flex flex-col gap-2 text-sm">
                @forelse($placements as $package)
                    <li>
                        <span class="font-mono text-xs text-base-content/60">{{ $package->code() }}</span>
                        · {{ $package->holder_label }}
                        <p>{{ $package->placed_at }}</p>
                    </li>
                @empty
                    <li class="text-base-content/60">Todavía no hay respuestas.</li>
                @endforelse
            </ul>
        </div>
    </div>

    @can('system')
        <form method="POST" action="{{ route('admin.calcos.summary.settings') }}" class="flex flex-col gap-4 rounded-xl border border-base-300 bg-base-100 p-5">
            @csrf
            @method('PUT')
            <h2 class="font-semibold">Límites</h2>
            <div class="grid gap-4 sm:grid-cols-3">
                <label class="dui-form-control">
                    <span class="dui-label-text">Días de acceso tras aprobar</span>
                    <input type="number" name="approval_days" min="1" max="730" required value="{{ old('approval_days', $settings->approvalDays) }}" class="dui-input dui-input-bordered dui-input-sm">
                </label>
                <label class="dui-form-control">
                    <span class="dui-label-text">Días de descarga de cada paquete</span>
                    <input type="number" name="package_days" min="1" max="90" required value="{{ old('package_days', $settings->packageDays) }}" class="dui-input dui-input-bordered dui-input-sm">
                </label>
                <label class="dui-form-control">
                    <span class="dui-label-text">Paquetes por persona por mes</span>
                    <input type="number" name="monthly_packages" min="1" max="50" required value="{{ old('monthly_packages', $settings->monthlyPackages) }}" class="dui-input dui-input-bordered dui-input-sm">
                </label>
            </div>
            <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm self-start">Guardar límites</button>
        </form>
    @endcan
@endsection
