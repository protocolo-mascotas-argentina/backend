@csrf

<div class="grid grid-cols-1 gap-6">
    <div>
        <label for="name" class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('sponsors.admin.creative') }}</label>
        <input type="text" name="name" id="name" required maxlength="100" value="{{ old('name', $creative->name) }}"
               class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm">
        @error('name')<span class="text-sm text-red-500">{{ $message }}</span>@enderror
    </div>

    <div>
        <label for="message" class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('sponsors.admin.message') }}</label>
        <input type="text" name="message" id="message" required
               minlength="{{ config('sponsors.creative.message_min') }}"
               maxlength="{{ config('sponsors.creative.message_max') }}"
               value="{{ old('message', $creative->message) }}"
               class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm">
        @error('message')<span class="text-sm text-red-500">{{ $message }}</span>@enderror
    </div>

    <div>
        <label for="destination_url" class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('sponsors.admin.destination_url') }}</label>
        <input type="url" name="destination_url" id="destination_url" required placeholder="https://"
               value="{{ old('destination_url', $creative->destination_url) }}"
               class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm">
        @error('destination_url')<span class="text-sm text-red-500">{{ $message }}</span>@enderror
    </div>

    <div>
        <label for="logo" class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('sponsors.admin.logo') }}</label>
        <input type="file" name="logo" id="logo" accept="image/png,image/webp,image/jpeg"
               class="mt-1 block w-full text-sm text-gray-700 dark:text-gray-200">
        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">PNG o WebP, hasta 1 MB, mínimo 400 × 200 px recomendado.</p>
        @error('logo')<span class="text-sm text-red-500">{{ $message }}</span>@enderror

        @if($creative->logoUrl())
            <img src="{{ $creative->logoUrl() }}" alt="{{ $creative->name }}" class="mt-3 h-20 w-40 object-contain">
        @endif
    </div>
</div>

<div class="mt-6 flex gap-3">
    <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm">{{ __('actions.save') }}</button>
    <a href="{{ route('admin.sponsors.contracts.edit', $contract) }}" class="dui-btn dui-btn-ghost dui-btn-sm">{{ __('actions.cancel') }}</a>
</div>
