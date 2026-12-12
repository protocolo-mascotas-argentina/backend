@csrf

<div class="grid grid-cols-1 gap-6 md:grid-cols-2">
    <div>
        <label for="name" class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('sponsors.admin.name') }}</label>
        <input type="text" name="name" id="name" required maxlength="120"
               value="{{ old('name', $sponsor->name) }}"
               class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm">
        @error('name')<span class="text-sm text-red-500">{{ $message }}</span>@enderror
    </div>

    <div>
        <label for="category" class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('sponsors.admin.category') }}</label>
        <select name="category" id="category" required
                class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm">
            @foreach($categories as $category)
                <option value="{{ $category->value }}" @selected(old('category', $sponsor->category?->value) === $category->value)>
                    {{ $category->label() }}
                </option>
            @endforeach
        </select>
        @error('category')<span class="text-sm text-red-500">{{ $message }}</span>@enderror
    </div>

    <div class="md:col-span-2">
        <label for="description" class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('sponsors.admin.description') }}</label>
        <textarea name="description" id="description" rows="3" maxlength="500"
                  class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm">{{ old('description', $sponsor->description) }}</textarea>
        @error('description')<span class="text-sm text-red-500">{{ $message }}</span>@enderror
    </div>

    <div>
        <label for="website_url" class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('sponsors.admin.website_url') }}</label>
        <input type="url" name="website_url" id="website_url" value="{{ old('website_url', $sponsor->website_url) }}"
               placeholder="https://"
               class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm">
        @error('website_url')<span class="text-sm text-red-500">{{ $message }}</span>@enderror
    </div>

    <div>
        <label for="whatsapp_url" class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('sponsors.admin.whatsapp_url') }}</label>
        <input type="url" name="whatsapp_url" id="whatsapp_url" value="{{ old('whatsapp_url', $sponsor->whatsapp_url) }}"
               placeholder="https://wa.me/5491100000000"
               class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm">
        @error('whatsapp_url')<span class="text-sm text-red-500">{{ $message }}</span>@enderror
    </div>

    <div>
        <label for="contact_name" class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('sponsors.admin.contact_name') }}</label>
        <input type="text" name="contact_name" id="contact_name" required maxlength="120"
               value="{{ old('contact_name', $sponsor->contact_name) }}"
               class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm">
        @error('contact_name')<span class="text-sm text-red-500">{{ $message }}</span>@enderror
    </div>

    <div>
        <label for="contact_email" class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('sponsors.admin.contact_email') }}</label>
        <input type="email" name="contact_email" id="contact_email" required maxlength="254"
               value="{{ old('contact_email', $sponsor->contact_email) }}"
               class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm">
        @error('contact_email')<span class="text-sm text-red-500">{{ $message }}</span>@enderror
    </div>

    <div>
        <label for="contact_phone" class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('sponsors.admin.contact_phone') }}</label>
        <input type="text" name="contact_phone" id="contact_phone" maxlength="40"
               value="{{ old('contact_phone', $sponsor->contact_phone) }}"
               class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm">
        @error('contact_phone')<span class="text-sm text-red-500">{{ $message }}</span>@enderror
    </div>

    <div>
        <label for="status" class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('sponsors.admin.status') }}</label>
        <select name="status" id="status" required
                class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm">
            @foreach($statuses as $status)
                <option value="{{ $status->value }}" @selected(old('status', $sponsor->status?->value) === $status->value)>
                    {{ $status->label() }}
                </option>
            @endforeach
        </select>
        @error('status')<span class="text-sm text-red-500">{{ $message }}</span>@enderror
    </div>
</div>

<div class="mt-6 flex gap-3">
    <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm">{{ __('actions.save') }}</button>
    <a href="{{ route('admin.sponsors.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">{{ __('actions.cancel') }}</a>
</div>
