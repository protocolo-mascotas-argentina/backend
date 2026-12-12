@extends('layouts.admin')

@section('title', $sponsor->name)

@section('content')
<div class="container mx-auto p-6">
    <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
        <div>
            <h1 class="text-2xl font-semibold text-gray-900 dark:text-white">{{ $sponsor->name }}</h1>
            <p class="text-sm text-gray-600 dark:text-gray-300">
                {{ $sponsor->category->label() }} ·
                {{ $sponsor->verification_status->label() }} ·
                {{ $sponsor->status->label() }}
            </p>
        </div>

        @if($canManage)
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.sponsors.edit', $sponsor) }}" class="dui-btn dui-btn-neutral dui-btn-sm">{{ __('sponsors.admin.edit') }}</a>

                @if(! $sponsor->isVerified())
                    <form action="{{ route('admin.sponsors.verify', $sponsor) }}" method="POST"
                          data-confirm="{{ __('sponsors.confirmation.verify') }}">
                        @csrf
                        <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm">{{ __('sponsors.admin.verify') }}</button>
                    </form>
                @endif

                @if($sponsor->status === App\Utils\Enums\SponsorStatus::Suspended)
                    <form action="{{ route('admin.sponsors.resume', $sponsor) }}" method="POST">
                        @csrf
                        <button type="submit" class="dui-btn dui-btn-neutral dui-btn-sm">{{ __('sponsors.admin.resume') }}</button>
                    </form>
                @endif

                <a href="{{ route('admin.sponsors.contracts.create', $sponsor) }}" class="dui-btn dui-btn-secondary dui-btn-sm">
                    + {{ __('sponsors.admin.contract') }}
                </a>
            </div>
        @endif
    </div>

    @include('admin._flash')

    @if($canManage && $sponsor->status !== App\Utils\Enums\SponsorStatus::Suspended)
        <form action="{{ route('admin.sponsors.suspend', $sponsor) }}" method="POST"
              class="mb-6 flex flex-wrap items-end gap-3 rounded-lg bg-white p-4 shadow dark:bg-gray-800"
              data-confirm="{{ __('sponsors.confirmation.suspend') }}">
            @csrf
            <div class="grow">
                <label for="suspension_reason" class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('sponsors.admin.suspension_reason') }}</label>
                <input type="text" name="suspension_reason" id="suspension_reason" maxlength="500"
                       class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 text-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white">
            </div>
            <button type="submit" class="dui-btn dui-btn-warning dui-btn-sm">{{ __('sponsors.admin.suspend') }}</button>
        </form>
    @endif

    @if($canManage)
        <div class="mb-6 rounded-lg bg-white p-4 text-sm shadow dark:bg-gray-800 dark:text-gray-200">
            <p><strong>{{ __('sponsors.admin.contact_name') }}:</strong> {{ $sponsor->contact_name }}</p>
            <p><strong>{{ __('sponsors.admin.contact_email') }}:</strong> {{ $sponsor->contact_email }}</p>
            <p><strong>{{ __('sponsors.admin.contact_phone') }}:</strong> {{ $sponsor->contact_phone ?? '—' }}</p>
        </div>
    @endif

    <h2 class="mb-3 text-xl font-semibold text-gray-900 dark:text-white">{{ __('sponsors.admin.contracts') }}</h2>

    @forelse($sponsor->contracts as $contract)
        <div class="mb-4 rounded-lg bg-white p-4 shadow dark:bg-gray-800">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="text-sm text-gray-700 dark:text-gray-200">
                    <p class="font-semibold text-gray-900 dark:text-white">{{ $contract->reference }}</p>
                    <p>{{ $catalog->packageLabel($contract->package_code) }} · {{ $contract->status->label() }}</p>
                    <p>{{ $contract->starts_at->format('d/m/Y H:i') }} → {{ $contract->ends_at->format('d/m/Y H:i') }}</p>
                    <p>{{ __('sponsors.admin.zones') }}: {{ $contract->zones->pluck('name')->implode(', ') ?: '—' }}</p>
                    <p>{{ __('sponsors.admin.placements') }}:
                        {{ collect($contract->placementCodes())->map(fn ($code) => $catalog->label($code))->implode(', ') ?: '—' }}
                    </p>
                    <p>{{ __('sponsors.admin.creatives') }}: {{ $contract->creatives->count() }}</p>
                    @if($canManage && $contract->agreed_amount)
                        <p>{{ __('sponsors.admin.agreed_amount') }}: {{ $contract->currency }} {{ $contract->agreed_amount }}</p>
                    @endif
                </div>

                @if($canManage)
                    <div class="flex flex-wrap gap-2">
                        <a href="{{ route('admin.sponsors.contracts.edit', $contract) }}" class="dui-btn dui-btn-neutral dui-btn-xs">{{ __('actions.edit') }}</a>

                        @if($contract->status->canTransitionTo(App\Utils\Enums\SponsorContractStatus::Active))
                            <form action="{{ route($contract->status === App\Utils\Enums\SponsorContractStatus::Suspended ? 'admin.sponsors.contracts.resume' : 'admin.sponsors.contracts.activate', $contract) }}" method="POST"
                                  data-confirm="{{ __('sponsors.confirmation.activate') }}">
                                @csrf
                                <button type="submit" class="dui-btn dui-btn-primary dui-btn-xs">
                                    {{ $contract->status === App\Utils\Enums\SponsorContractStatus::Suspended ? __('sponsors.admin.resume') : __('sponsors.admin.activate') }}
                                </button>
                            </form>
                        @endif

                        @if($contract->status->canTransitionTo(App\Utils\Enums\SponsorContractStatus::Suspended))
                            <form action="{{ route('admin.sponsors.contracts.suspend', $contract) }}" method="POST">
                                @csrf
                                <button type="submit" class="dui-btn dui-btn-warning dui-btn-xs">{{ __('sponsors.admin.suspend') }}</button>
                            </form>
                        @endif

                        @if($contract->status->canTransitionTo(App\Utils\Enums\SponsorContractStatus::Cancelled))
                            <form action="{{ route('admin.sponsors.contracts.cancel', $contract) }}" method="POST"
                                  data-confirm="{{ __('sponsors.confirmation.cancel') }}">
                                @csrf
                                <button type="submit" class="dui-btn dui-btn-error dui-btn-xs">{{ __('sponsors.admin.cancel') }}</button>
                            </form>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    @empty
        <p class="text-gray-500 dark:text-gray-400">—</p>
    @endforelse
</div>
@endsection
