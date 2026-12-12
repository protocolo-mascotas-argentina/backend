<fieldset class="rounded-2xl bg-white p-5 shadow-sm dark:bg-gray-900">
    <legend class="px-1 text-lg font-semibold text-gray-900 dark:text-gray-100">¿Para qué te sumaste?</legend>
    <p class="text-sm text-gray-500 dark:text-gray-400">Podés elegir más de una.</p>

    <div class="mt-4 grid gap-2 sm:grid-cols-2">
        @foreach ($intents as $intent)
            <label class="flex items-start gap-3 rounded-xl border border-gray-200 p-3 transition hover:bg-orange-50 dark:border-gray-700 dark:hover:bg-orange-900/20">
                <input type="checkbox" name="intents[]" value="{{ $intent->value }}" x-model="intents"
                       @checked(in_array($intent->value, old('intents', $intake?->intents?->all() ?? []), true))
                       class="mt-0.5 rounded border-gray-300 text-orange-600 focus:ring-orange-500 dark:border-gray-600 dark:bg-gray-800">
                <span class="text-sm text-gray-800 dark:text-gray-200">{{ $intent->label() }}</span>
            </label>
        @endforeach
    </div>
    @error('intents') <p class="mt-2 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
    @error('intents.*') <p class="mt-2 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror

    <div class="mt-4" x-show="intents.includes(@js($otherIntent))">
        <label for="intent_other" class="block text-sm font-medium text-gray-700 dark:text-gray-300">¿Cuál?</label>
        <input type="text" id="intent_other" name="intent_other" maxlength="200" value="{{ old('intent_other', $intake?->intent_other) }}"
               class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100">
        @error('intent_other') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
    </div>
</fieldset>

<fieldset class="rounded-2xl bg-white p-5 shadow-sm dark:bg-gray-900">
    <legend class="px-1 text-lg font-semibold text-gray-900 dark:text-gray-100">¿Quién sos?</legend>

    <div class="mt-4 grid gap-2 sm:grid-cols-2">
        @foreach ($identities as $identity)
            <label class="flex items-start gap-3 rounded-xl border border-gray-200 p-3 transition hover:bg-orange-50 dark:border-gray-700 dark:hover:bg-orange-900/20">
                <input type="radio" name="identity" value="{{ $identity->value }}" x-model="identity"
                       @checked(old('identity', $intake?->identity?->value) === $identity->value)
                       class="mt-0.5 border-gray-300 text-orange-600 focus:ring-orange-500 dark:border-gray-600 dark:bg-gray-800">
                <span class="text-sm text-gray-800 dark:text-gray-200">{{ $identity->label() }}</span>
            </label>
        @endforeach
    </div>
    @error('identity') <p class="mt-2 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror

    <div class="mt-4" x-show="identity === @js($otherIdentity)">
        <label for="identity_other" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Contanos un poco más</label>
        <input type="text" id="identity_other" name="identity_other" maxlength="200" value="{{ old('identity_other', $intake?->identity_other) }}"
               class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100">
        @error('identity_other') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
    </div>

    <div class="mt-4 grid gap-4 sm:grid-cols-3" x-show="businesses.includes(identity)">
        <div>
            <label for="business_name" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Nombre del espacio</label>
            <input type="text" id="business_name" name="business_name" maxlength="150" value="{{ old('business_name', $intake?->business_name) }}"
                   class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100">
        </div>
        <div>
            <label for="business_locality" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Localidad</label>
            <input type="text" id="business_locality" name="business_locality" maxlength="150" value="{{ old('business_locality', $intake?->business_locality) }}"
                   class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100">
        </div>
        <div>
            <label for="business_contact" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Teléfono o Instagram</label>
            <input type="text" id="business_contact" name="business_contact" maxlength="150" value="{{ old('business_contact', $intake?->business_contact) }}"
                   class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100">
        </div>
        <p class="text-xs text-gray-500 sm:col-span-3 dark:text-gray-400">Opcional. El equipo puede escribirte a este contacto para contarte cómo sumarte.</p>
    </div>
</fieldset>
