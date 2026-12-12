@csrf

<div class="grid grid-cols-1 gap-6 md:grid-cols-2">
    <div>
        <label for="reference" class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('sponsors.admin.contract_reference') }}</label>
        <input type="text" name="reference" id="reference" required maxlength="60"
               value="{{ old('reference', $contract->reference) }}"
               class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm">
        @error('reference')<span class="text-sm text-red-500">{{ $message }}</span>@enderror
    </div>

    <div>
        <label for="package_code" class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('sponsors.admin.package') }}</label>
        <select name="package_code" id="package_code" required
                class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm">
            @foreach($catalog->packages() as $code => $package)
                <option value="{{ $code }}" @selected(old('package_code', $contract->package_code) === $code)>{{ $package['label'] }}</option>
            @endforeach
        </select>
        @error('package_code')<span class="text-sm text-red-500">{{ $message }}</span>@enderror
    </div>

    <div>
        <label for="starts_at" class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('sponsors.admin.starts_at') }}</label>
        <input type="datetime-local" name="starts_at" id="starts_at" required
               value="{{ old('starts_at', $contract->starts_at?->format('Y-m-d\TH:i')) }}"
               class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm">
        @error('starts_at')<span class="text-sm text-red-500">{{ $message }}</span>@enderror
    </div>

    <div>
        <label for="ends_at" class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('sponsors.admin.ends_at') }}</label>
        <input type="datetime-local" name="ends_at" id="ends_at" required
               value="{{ old('ends_at', $contract->ends_at?->format('Y-m-d\TH:i')) }}"
               class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm">
        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">La fecha de finalización es exclusiva.</p>
        @error('ends_at')<span class="text-sm text-red-500">{{ $message }}</span>@enderror
    </div>

    <div>
        <label for="currency" class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('sponsors.admin.currency') }}</label>
        <input type="text" name="currency" id="currency" maxlength="3" value="{{ old('currency', $contract->currency ?? 'ARS') }}"
               class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm">
        @error('currency')<span class="text-sm text-red-500">{{ $message }}</span>@enderror
    </div>

    <div>
        <label for="agreed_amount" class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('sponsors.admin.agreed_amount') }}</label>
        <input type="number" step="0.01" min="0" name="agreed_amount" id="agreed_amount"
               value="{{ old('agreed_amount', $contract->agreed_amount) }}"
               class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm">
        @error('agreed_amount')<span class="text-sm text-red-500">{{ $message }}</span>@enderror
    </div>

    <div>
        <span class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('sponsors.admin.zones') }}</span>
        <div class="mt-1 max-h-56 overflow-y-auto rounded-md border border-gray-300 p-2 dark:border-gray-600">
            @foreach($zones as $zone)
                <label class="flex items-center gap-2 py-1 text-sm text-gray-700 dark:text-gray-200">
                    <input type="checkbox" name="zones[]" value="{{ $zone->id }}"
                           @checked(in_array($zone->id, old('zones', $selectedZones)))>
                    {{ $zone->name }} <span class="text-xs text-gray-500">({{ $zone->type->label() }})</span>
                </label>
            @endforeach
        </div>
        @error('zones')<span class="text-sm text-red-500">{{ $message }}</span>@enderror
    </div>

    <div>
        <span class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('sponsors.admin.placements') }}</span>
        <div class="mt-1 rounded-md border border-gray-300 p-2 dark:border-gray-600">
            @foreach($catalog->all() as $code => $placement)
                <label class="flex items-center gap-2 py-1 text-sm text-gray-700 dark:text-gray-200">
                    <input type="checkbox" name="placements[]" value="{{ $code }}"
                           @checked(in_array($code, old('placements', $selectedPlacements)))>
                    {{ $placement['label'] }}
                </label>
            @endforeach
        </div>
        @error('placements')<span class="text-sm text-red-500">{{ $message }}</span>@enderror
    </div>

    <div class="md:col-span-2">
        <label for="internal_notes" class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('sponsors.admin.internal_notes') }}</label>
        <textarea name="internal_notes" id="internal_notes" rows="3"
                  class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm">{{ old('internal_notes', $contract->internal_notes) }}</textarea>
    </div>

    <div class="md:col-span-2">
        <label for="overlap_reason" class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('sponsors.admin.overlap_reason') }}</label>
        <input type="text" name="overlap_reason" id="overlap_reason" maxlength="500"
               value="{{ old('overlap_reason', $contract->overlap_reason) }}"
               class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm">
        @error('overlap_reason')<span class="text-sm text-red-500">{{ $message }}</span>@enderror
    </div>
</div>

<div class="mt-6 flex gap-3">
    <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm">{{ __('actions.save') }}</button>
    <a href="{{ route('admin.sponsors.show', $sponsor) }}" class="dui-btn dui-btn-ghost dui-btn-sm">{{ __('actions.cancel') }}</a>
</div>
