@extends('layouts.admin')

@section('title', __('sponsors.admin.reports'))

@section('content')
<div class="container mx-auto p-6">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold text-gray-900 dark:text-white">{{ __('sponsors.admin.reports') }}</h1>

        <div class="flex flex-wrap items-center gap-2">
            <form method="GET" class="flex items-center gap-2">
                <label for="month" class="text-sm text-gray-700 dark:text-gray-300">{{ __('sponsors.admin.month') }}</label>
                <input type="month" name="month" id="month" value="{{ $month->format('Y-m') }}"
                       class="rounded-md border border-gray-300 px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                <button type="submit" class="dui-btn dui-btn-neutral dui-btn-xs">Ver</button>
            </form>

            <a href="{{ route('admin.sponsors.reports.export', ['month' => $month->format('Y-m')]) }}" class="dui-btn dui-btn-primary dui-btn-sm">
                {{ __('sponsors.admin.export_csv') }}
            </a>

            @can('create', App\Models\Sponsor::class)
                <form action="{{ route('admin.sponsors.cache.clear') }}" method="POST">
                    @csrf
                    <button type="submit" class="dui-btn dui-btn-ghost dui-btn-sm">{{ __('sponsors.admin.clear_cache') }}</button>
                </form>
            @endcan
        </div>
    </div>

    @include('admin._flash')

    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
        <div class="rounded-lg bg-white p-4 shadow dark:bg-gray-800">
            <h2 class="mb-3 text-lg font-semibold text-gray-900 dark:text-white">{{ __('sponsors.admin.sponsors') }}</h2>
            <table class="min-w-full text-sm dark:text-gray-200">
                <thead>
                    <tr class="text-left text-xs uppercase text-gray-500 dark:text-gray-400">
                        <th class="py-2">{{ __('sponsors.admin.sponsor') }}</th>
                        <th class="py-2">{{ __('sponsors.admin.impressions') }}</th>
                        <th class="py-2">{{ __('sponsors.admin.clicks') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($bySponsor as $name => $totals)
                        <tr class="border-t border-gray-200 dark:border-gray-700">
                            <td class="py-2">{{ $name }}</td>
                            <td class="py-2">{{ $totals['impressions'] }}</td>
                            <td class="py-2">{{ $totals['clicks'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="py-4 text-center text-gray-500 dark:text-gray-400">—</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="rounded-lg bg-white p-4 shadow dark:bg-gray-800">
            <h2 class="mb-3 text-lg font-semibold text-gray-900 dark:text-white">{{ __('sponsors.admin.zones') }}</h2>
            <table class="min-w-full text-sm dark:text-gray-200">
                <thead>
                    <tr class="text-left text-xs uppercase text-gray-500 dark:text-gray-400">
                        <th class="py-2">{{ __('sponsors.admin.zone') }}</th>
                        <th class="py-2">{{ __('sponsors.admin.impressions') }}</th>
                        <th class="py-2">{{ __('sponsors.admin.clicks') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($byZone as $name => $totals)
                        <tr class="border-t border-gray-200 dark:border-gray-700">
                            <td class="py-2">{{ $name }}</td>
                            <td class="py-2">{{ $totals['impressions'] }}</td>
                            <td class="py-2">{{ $totals['clicks'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="py-4 text-center text-gray-500 dark:text-gray-400">—</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <p class="mt-4 text-xs text-gray-500 dark:text-gray-400">
        Las impresiones cuentan renderizados de la tarjeta, no personas alcanzadas: no se guarda ningún dato del visitante.
    </p>
</div>
@endsection
