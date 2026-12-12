@extends('layouts.admin')

@section('title', $contract->reference)

@section('content')
<div class="container mx-auto p-6">
    <div class="mx-auto max-w-3xl">
        <h1 class="mb-4 text-2xl font-semibold text-gray-900 dark:text-white">
            {{ $contract->reference }} · {{ $sponsor->name }}
        </h1>

        @include('admin._flash')

        @if($activationProblems)
            <div class="mb-4 rounded border border-amber-300 bg-amber-50 p-4 text-sm text-amber-800">
                <p class="font-semibold">{{ __('sponsors.validation.activation_requirements') }}</p>
                <ul class="mt-2 list-disc pl-5">
                    @foreach($activationProblems as $problem)
                        <li>{{ $problem }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('admin.sponsors.contracts.update', $contract) }}" method="POST" class="rounded-lg bg-white p-6 shadow-md dark:bg-gray-800">
            @method('PUT')
            @include('admin.sponsors.contracts._form')
        </form>

        <div class="mt-6 rounded-lg bg-white p-6 shadow-md dark:bg-gray-800">
            <div class="mb-3 flex items-center justify-between">
                <h2 class="text-xl font-semibold text-gray-900 dark:text-white">{{ __('sponsors.admin.creatives') }}</h2>
                <a href="{{ route('admin.sponsors.creatives.create', $contract) }}" class="dui-btn dui-btn-secondary dui-btn-xs">+ {{ __('sponsors.admin.creative') }}</a>
            </div>

            @forelse($contract->creatives as $creative)
                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-gray-200 py-3 text-sm dark:border-gray-700 dark:text-gray-200">
                    <div>
                        <p class="font-semibold">{{ $creative->name }} — {{ $creative->status->label() }}</p>
                        <p>{{ $creative->message }}</p>
                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ $creative->destination_url }}</p>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <a href="{{ route('admin.sponsors.creatives.edit', $creative) }}" class="dui-btn dui-btn-neutral dui-btn-xs">{{ __('actions.edit') }}</a>

                        @if(! $creative->isApproved())
                            <form action="{{ route('admin.sponsors.creatives.approve', $creative) }}" method="POST">
                                @csrf
                                <button type="submit" class="dui-btn dui-btn-primary dui-btn-xs">{{ __('sponsors.admin.approve') }}</button>
                            </form>
                        @endif

                        <form action="{{ route('admin.sponsors.creatives.reject', $creative) }}" method="POST" class="flex items-center gap-1">
                            @csrf
                            <input type="text" name="rejection_reason" required maxlength="500" placeholder="{{ __('sponsors.admin.reject') }}"
                                   class="w-40 rounded-md border border-gray-300 px-2 py-1 text-xs dark:border-gray-600 dark:bg-gray-700 dark:text-white">
                            <button type="submit" class="dui-btn dui-btn-error dui-btn-xs">{{ __('sponsors.admin.reject') }}</button>
                        </form>
                    </div>
                </div>
            @empty
                <p class="text-gray-500 dark:text-gray-400">—</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
