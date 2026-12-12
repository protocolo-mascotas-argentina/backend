@extends('layouts.admin')

@section('title', __('sponsors.admin.title'))

@section('content')
<div class="container mx-auto p-6">
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <h1 class="text-2xl font-semibold text-gray-900 dark:text-white">{{ __('sponsors.admin.title') }}</h1>

        <div class="flex flex-wrap gap-2">
            @can('create', App\Models\Sponsor::class)
                <a href="{{ route('admin.sponsors.create') }}" class="dui-btn dui-btn-primary dui-btn-sm">{{ __('sponsors.admin.create') }}</a>
            @endcan
            <a href="{{ route('admin.zones.index') }}" class="dui-btn dui-btn-neutral dui-btn-sm">{{ __('sponsors.admin.zones') }}</a>
            <a href="{{ route('admin.sponsors.reports.index') }}" class="dui-btn dui-btn-neutral dui-btn-sm">{{ __('sponsors.admin.reports') }}</a>
        </div>
    </div>

    @include('admin._flash')

    <form method="GET" class="mb-6 grid grid-cols-1 gap-3 rounded-lg bg-white p-4 shadow dark:bg-gray-800 md:grid-cols-6">
        <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="{{ __('sponsors.admin.name') }}"
               class="rounded-md border border-gray-300 px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">

        <select name="category" class="rounded-md border border-gray-300 px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
            <option value="">{{ __('sponsors.admin.category') }}</option>
            @foreach($categories as $category)
                <option value="{{ $category->value }}" @selected(($filters['category'] ?? null) === $category->value)>{{ $category->label() }}</option>
            @endforeach
        </select>

        <select name="status" class="rounded-md border border-gray-300 px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
            <option value="">{{ __('sponsors.admin.status') }}</option>
            @foreach($statuses as $status)
                <option value="{{ $status->value }}" @selected(($filters['status'] ?? null) === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>

        <select name="verification_status" class="rounded-md border border-gray-300 px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
            <option value="">{{ __('sponsors.admin.verification_status') }}</option>
            @foreach($verificationStatuses as $status)
                <option value="{{ $status->value }}" @selected(($filters['verification_status'] ?? null) === $status->value)>{{ $status->label() }}</option>
            @endforeach
        </select>

        <select name="zone" class="rounded-md border border-gray-300 px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
            <option value="">{{ __('sponsors.admin.zone') }}</option>
            @foreach($zones as $zone)
                <option value="{{ $zone->id }}" @selected((string) ($filters['zone'] ?? '') === (string) $zone->id)>{{ $zone->name }}</option>
            @endforeach
        </select>

        <div class="flex items-center gap-3">
            <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                <input type="checkbox" name="ending_soon" value="1" @checked($filters['ending_soon'] ?? false)>
                {{ __('sponsors.admin.ending_soon') }}
            </label>
            <button type="submit" class="dui-btn dui-btn-neutral dui-btn-xs">Filtrar</button>
        </div>
    </form>

    <div class="overflow-x-auto rounded-lg bg-white shadow dark:bg-gray-800">
        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
            <thead class="bg-gray-50 dark:bg-gray-700">
                <tr class="text-left text-xs font-semibold uppercase text-gray-500 dark:text-gray-300">
                    <th class="px-4 py-3">{{ __('sponsors.admin.name') }}</th>
                    <th class="px-4 py-3">{{ __('sponsors.admin.category') }}</th>
                    <th class="px-4 py-3">{{ __('sponsors.admin.verification_status') }}</th>
                    <th class="px-4 py-3">{{ __('sponsors.admin.status') }}</th>
                    <th class="px-4 py-3">{{ __('sponsors.admin.contracts') }}</th>
                    <th class="px-4 py-3">{{ __('sponsors.admin.zones') }}</th>
                    <th class="px-4 py-3">{{ __('sponsors.admin.ends_at') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 text-sm dark:divide-gray-700 dark:text-gray-200">
                @forelse($sponsors as $sponsor)
                    <tr>
                        <td class="px-4 py-3">
                            <a href="{{ route('admin.sponsors.show', $sponsor) }}" class="font-semibold text-indigo-600 hover:underline dark:text-indigo-400">
                                {{ $sponsor->name }}
                            </a>
                        </td>
                        <td class="px-4 py-3">{{ $sponsor->category->label() }}</td>
                        <td class="px-4 py-3">{{ $sponsor->verification_status->label() }}</td>
                        <td class="px-4 py-3">{{ $sponsor->status->label() }}</td>
                        <td class="px-4 py-3">{{ $sponsor->active_contracts_count }}</td>
                        <td class="px-4 py-3">{{ $sponsor->contracts->pluck('zones')->flatten()->pluck('name')->unique()->implode(', ') ?: '—' }}</td>
                        <td class="px-4 py-3">{{ optional($sponsor->contracts->sortBy('ends_at')->first())->ends_at?->format('d/m/Y') ?? '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="px-4 py-6 text-center text-gray-500 dark:text-gray-400">{{ __('sponsors.admin.no_results') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
