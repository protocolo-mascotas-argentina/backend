<section>
    <header>
        <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
            Nombre de Usuario
        </h2>

        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
            Actualiza tu nombre de usuario único. Este será visible en tu perfil público y se usará en tu URL personalizada.
        </p>
    </header>

    <form method="post" action="{{ route('profile.username.update') }}" class="mt-6 space-y-6">
        @csrf
        @method('patch')

        <div>
            <x-input-label for="username" value="Nombre de Usuario" />
            <x-text-input
                id="username"
                name="username"
                type="text"
                class="mt-1 block w-full"
                :value="old('username', $user->username)"
                required
                autocomplete="username"
                placeholder="usuario123"
            />
            <x-input-error class="mt-2" :messages="$errors->get('username')" />

            <p class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                • Entre 3 y 30 caracteres<br>
                • Solo letras, números, guiones (-) y guiones bajos (_)<br>
                • Debe comenzar y terminar con letra o número
            </p>

            @if ($user->username_changed_at)
                <p class="mt-3 text-sm text-gray-600 dark:text-gray-400">
                    <span class="font-medium">Último cambio:</span>
                    {{ $user->username_changed_at->locale('es')->diffForHumans() }}
                </p>

                @php
                    $daysSinceLastChange = $user->username_changed_at->diffInDays(now());
                    $daysUntilNextChange = intval(max(0, 30 - $daysSinceLastChange));
                @endphp

                @if ($daysUntilNextChange > 0)
                    <p class="mt-1 text-sm text-amber-600 dark:text-amber-400">
                        <svg class="inline-block w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd"></path>
                        </svg>
                        Podrás cambiar tu nombre de usuario nuevamente en {{ $daysUntilNextChange }} {{ $daysUntilNextChange === 1 ? 'día' : 'días' }}
                    </p>
                @else
                    <p class="mt-1 text-sm text-green-600 dark:text-green-400">
                        <svg class="inline-block w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path>
                        </svg>
                        Puedes cambiar tu nombre de usuario ahora
                    </p>
                @endif
            @else
                <p class="mt-3 text-sm text-gray-600 dark:text-gray-400">
                    Aún no has cambiado tu nombre de usuario.
                </p>
            @endif
        </div>

        <div class="flex items-center gap-4">
            <x-primary-button>Actualizar Nombre de Usuario</x-primary-button>

            @if (session('status') === 'username-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 3000)"
                    class="text-sm text-green-600 dark:text-green-400 font-medium"
                >¡Nombre de usuario actualizado exitosamente!</p>
            @endif
        </div>
    </form>
</section>
