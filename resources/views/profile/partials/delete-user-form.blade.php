<section class="space-y-6">
    <header>
        <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100">
            Eliminar mi cuenta
        </h2>

        <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
            Eliminar tu cuenta es una acción permanente. Tus datos personales serán eliminados o anonimizados. Las publicaciones de mascotas que hayas creado se preservan para la comunidad, pero quedan desvinculadas de tu información personal.
        </p>
    </header>

    <form
        method="POST"
        action="{{ route('profile.destroy') }}"
        x-data="{
            reason: '{{ old('reason', '') }}',
            confirm: '{{ old('confirm_phrase', '') }}',
            get reasonLength() { return this.reason.length; },
            get canSubmit() { return this.reasonLength >= 20 && this.confirm === 'ELIMINAR'; },
            pickReason(text) { this.reason = text; },
            submitForm($event) {
                $event.preventDefault();
                if (!this.canSubmit) return;
                Swal.fire({
                    title: '¿Eliminar tu cuenta?',
                    text: 'Esta acción es irreversible. Tu cuenta y datos personales serán eliminados.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc2626',
                    cancelButtonColor: '#6b7280',
                    confirmButtonText: 'Sí, eliminar mi cuenta',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (result.isConfirmed) { $event.target.submit(); }
                });
            }
        }"
        @submit="submitForm($event)"
    >
        @csrf
        @method('delete')

        <div class="mt-4">
            <label for="reason" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                Motivo de la eliminación <span class="text-red-600">*</span>
            </label>
            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                Contanos por qué te vas. Mínimo 20 caracteres.
            </p>

            <div class="mt-2 flex flex-wrap gap-2">
                @foreach ([
                    'Ya encontré a mi mascota.',
                    'No uso más la plataforma.',
                    'Tengo problemas de privacidad.',
                    'Recibo demasiadas notificaciones.',
                ] as $preset)
                    <button
                        type="button"
                        @click="pickReason('{{ $preset }}')"
                        class="text-xs px-3 py-1 rounded-full border border-gray-300 bg-gray-50 hover:bg-gray-100 dark:bg-gray-700 dark:border-gray-600 dark:text-gray-200"
                    >
                        {{ $preset }}
                    </button>
                @endforeach
            </div>

            <textarea
                id="reason"
                name="reason"
                rows="4"
                x-model="reason"
                class="mt-2 block w-full border border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-red-400"
                placeholder="Escribí tu motivo (mínimo 20 caracteres)..."
            ></textarea>

            <p class="text-xs mt-1" :class="reasonLength >= 20 ? 'text-green-600' : 'text-gray-500'">
                <span x-text="reasonLength"></span>/20 caracteres mínimos
            </p>

            @error('reason')
                <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="mt-6">
            <label for="confirm_phrase" class="block text-sm font-medium text-gray-700 dark:text-gray-300">
                Para confirmar, escribí <span class="font-bold text-red-600">ELIMINAR</span>
            </label>
            <input
                id="confirm_phrase"
                name="confirm_phrase"
                type="text"
                autocomplete="off"
                x-model="confirm"
                class="mt-2 block w-3/4 border border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-red-400 uppercase tracking-widest"
            />
            @error('confirm_phrase')
                <p class="text-red-600 text-sm mt-1">{{ $message }}</p>
            @enderror
        </div>

        <div class="mt-6">
            <button
                type="submit"
                :disabled="!canSubmit"
                :class="canSubmit ? 'bg-red-600 hover:bg-red-700 cursor-pointer' : 'bg-gray-300 cursor-not-allowed'"
                class="text-white px-5 py-2.5 rounded-lg font-medium shadow-md transition"
            >
                Eliminar mi cuenta definitivamente
            </button>
        </div>
    </form>
</section>
