<header>
    <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
        Avisos en la aplicación
    </h2>

    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
        Elegí qué te avisamos con la campanita. Silenciar deja el aviso en la lista pero no enciende el punto rojo;
        desactivar hace que no se genere.
    </p>
</header>

@if ($pushOffered ?? false)
    <x-push.opt-in-card context="preferences" class="mt-6" />
@endif

<form method="POST" action="{{ route('notifications.preferences.update') }}" class="mt-6 space-y-4">
    @csrf
    @method('PUT')

    @foreach ($notificationTypes as $type)
        <div class="rounded-lg border border-gray-200 p-4 dark:border-gray-700">
            <div class="flex items-start gap-3">
                <span class="text-xl leading-none">{{ $type->icon() }}</span>
                <div class="min-w-0 flex-1">
                    <p class="text-sm font-medium text-gray-800 dark:text-gray-100">{{ $type->label() }}</p>
                    <p class="text-sm text-gray-600 dark:text-gray-400">{{ $type->description() }}</p>

                    <div class="mt-3 flex flex-wrap gap-6">
                        <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                            <input type="hidden" name="types[{{ $type->value }}][enabled]" value="0">
                            <input type="checkbox"
                                   name="types[{{ $type->value }}][enabled]"
                                   value="1"
                                   class="rounded border-gray-300 text-orange-600 focus:ring focus:ring-orange-200"
                                   @checked($notificationPreferences->get($type->value)?->enabled ?? true)>
                            Recibir
                        </label>

                        <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                            <input type="hidden" name="types[{{ $type->value }}][muted]" value="0">
                            <input type="checkbox"
                                   name="types[{{ $type->value }}][muted]"
                                   value="1"
                                   class="rounded border-gray-300 text-orange-600 focus:ring focus:ring-orange-200"
                                   @checked($notificationPreferences->get($type->value)?->muted ?? false)>
                            Silenciar
                        </label>

                        @if (($pushOffered ?? false) && ! $type->isGeneral())
                            <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-300">
                                <input type="hidden" name="types[{{ $type->value }}][push]" value="0">
                                <input type="checkbox"
                                       name="types[{{ $type->value }}][push]"
                                       value="1"
                                       class="rounded border-gray-300 text-orange-600 focus:ring focus:ring-orange-200"
                                       @checked($notificationPreferences->get($type->value)?->push ?? $type->pushesByDefault())>
                                Al celular
                            </label>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endforeach

    <div class="flex items-center gap-4">
        <button type="submit"
                class="rounded-lg bg-orange-600 px-5 py-2.5 font-medium text-white shadow-md transition hover:bg-orange-700">
            Guardar avisos
        </button>

        @if (session('success'))
            <p class="text-sm text-gray-600 dark:text-gray-400">{{ session('success') }}</p>
        @endif
    </div>
</form>
