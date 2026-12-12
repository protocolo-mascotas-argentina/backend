<x-guest-layout>
    <x-auth.heading title="Elegí una contraseña nueva" />

    <form method="POST" action="{{ route('password.store') }}" class="space-y-3" x-data="{ password: '', confirmation: '' }">
        @csrf

        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <x-auth.field name="email" label="Email" type="email" :value="old('email', $request->email)" required autofocus autocomplete="username" />

        <x-auth.field name="password" label="Contraseña nueva" type="password" required minlength="8" autocomplete="new-password" aria-describedby="password-hint" x-model="password">
            <x-slot name="hint">
                <p id="password-hint" class="text-xs text-base-content/60">Mínimo 8 caracteres.</p>
            </x-slot>
        </x-auth.field>

        <x-auth.field name="password_confirmation" label="Repetí la contraseña" type="password" required autocomplete="new-password" aria-describedby="password-mismatch" x-model="confirmation">
            <x-slot name="hint">
                <p id="password-mismatch" x-cloak x-show="confirmation.length > 0 && confirmation !== password" class="text-xs text-error" role="status">
                    Las contraseñas no coinciden.
                </p>
            </x-slot>
        </x-auth.field>

        <button type="submit" class="dui-btn dui-btn-primary dui-btn-block text-base">Guardar contraseña</button>
    </form>
</x-guest-layout>
