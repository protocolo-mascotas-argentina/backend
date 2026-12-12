@extends('layouts.admin')

@section('title', __('sponsors.admin.zones'))

@section('content')
<div class="container mx-auto p-6">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold text-gray-900 dark:text-white">{{ __('sponsors.admin.zones') }}</h1>

        <div class="flex gap-2">
            @can('create', App\Models\Zone::class)
                <a href="{{ route('admin.zones.create') }}" class="dui-btn dui-btn-primary dui-btn-sm">+ {{ __('sponsors.admin.zone') }}</a>
            @endcan
            <a href="{{ route('admin.sponsors.index') }}" class="dui-btn dui-btn-neutral dui-btn-sm">{{ __('sponsors.admin.title') }}</a>
        </div>
    </div>

    @include('admin._flash')

    <div class="overflow-x-auto rounded-lg bg-white shadow dark:bg-gray-800">
        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
            <thead class="bg-gray-50 dark:bg-gray-700">
                <tr class="text-left text-xs font-semibold uppercase text-gray-500 dark:text-gray-300">
                    <th class="px-4 py-3">{{ __('sponsors.admin.zone') }}</th>
                    <th class="px-4 py-3">{{ __('sponsors.admin.zone_type') }}</th>
                    <th class="px-4 py-3">{{ __('sponsors.admin.zone_parent') }}</th>
                    <th class="px-4 py-3">{{ __('sponsors.admin.zone_slug') }}</th>
                    <th class="px-4 py-3">{{ __('sponsors.admin.contracts') }}</th>
                    <th class="px-4 py-3">{{ __('sponsors.admin.zone_active') }}</th>
                    <th class="px-4 py-3"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 text-sm dark:divide-gray-700 dark:text-gray-200">
                @forelse($zones as $zone)
                    <tr>
                        <td class="px-4 py-3">
                            <a href="{{ route('zones.show', $zone) }}" class="text-indigo-600 hover:underline dark:text-indigo-400">{{ $zone->name }}</a>
                        </td>
                        <td class="px-4 py-3">{{ $zone->type->label() }}</td>
                        <td class="px-4 py-3">{{ $zone->parent?->name ?? '—' }}</td>
                        <td class="px-4 py-3 font-mono text-xs">{{ $zone->slug }}</td>
                        <td class="px-4 py-3">{{ $zone->contract_zones_count }}</td>
                        <td class="px-4 py-3">{{ $zone->is_active ? 'Sí' : 'No' }}</td>
                        <td class="px-4 py-3 text-right">
                            @can('update', $zone)
                                <a href="{{ route('admin.zones.edit', $zone) }}" class="dui-btn dui-btn-neutral dui-btn-xs">{{ __('actions.edit') }}</a>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-6 text-center text-gray-500 dark:text-gray-400">—</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
