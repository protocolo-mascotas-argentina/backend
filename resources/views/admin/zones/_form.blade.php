@csrf

<div class="grid grid-cols-1 gap-6 md:grid-cols-2">
    <div>
        <label for="name" class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('sponsors.admin.zone') }}</label>
        <input type="text" name="name" id="name" required maxlength="120" value="{{ old('name', $zone->name) }}"
               class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm">
        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
            Tiene que coincidir con el barrio, la ciudad o la provincia tal como se guarda en las publicaciones.
        </p>
        @error('name')<span class="text-sm text-red-500">{{ $message }}</span>@enderror
        @error('slug')<span class="text-sm text-red-500">{{ $message }}</span>@enderror
    </div>

    <div>
        <label for="type" class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('sponsors.admin.zone_type') }}</label>
        <select name="type" id="type" required
                class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm">
            @foreach($types as $type)
                <option value="{{ $type->value }}" @selected(old('type', $zone->type?->value) === $type->value)>{{ $type->label() }}</option>
            @endforeach
        </select>
        @error('type')<span class="text-sm text-red-500">{{ $message }}</span>@enderror
    </div>

    <div>
        <label for="parent_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ __('sponsors.admin.zone_parent') }}</label>
        <select name="parent_id" id="parent_id"
                class="mt-1 block w-full rounded-md border border-gray-300 px-3 py-2 shadow-sm dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm">
            <option value="">—</option>
            @foreach($parents as $parent)
                <option value="{{ $parent->id }}" @selected((string) old('parent_id', $zone->parent_id) === (string) $parent->id)>
                    {{ $parent->name }} ({{ $parent->type->label() }})
                </option>
            @endforeach
        </select>
        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
            La zona padre es informativa: el patrocinio nunca se hereda, cada zona se contrata explícitamente.
        </p>
        @error('parent_id')<span class="text-sm text-red-500">{{ $message }}</span>@enderror
    </div>

    <div class="flex items-end">
        <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $zone->is_active))>
            {{ __('sponsors.admin.zone_active') }}
        </label>
    </div>
</div>

<div class="mt-6 flex gap-3">
    <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm">{{ __('actions.save') }}</button>
    <a href="{{ route('admin.zones.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">{{ __('actions.cancel') }}</a>
</div>
