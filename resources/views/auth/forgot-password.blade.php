<x-guest-layout>
    <x-auth.heading title="Recuperá tu contraseña">
        Ingresá tu email y te enviamos un enlace para elegir una contraseña nueva.
    </x-auth.heading>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="space-y-3">
        @csrf

        <x-auth.field name="email" label="Email" type="email" :value="old('email')" required autofocus autocomplete="username" />

        <button type="submit" class="dui-btn dui-btn-primary dui-btn-block text-base">Enviarme el enlace</button>
    </form>

    <x-slot name="after">
        <p class="mt-4 text-center text-sm text-base-content/70">
            ¿Te acordaste?
            <a href="{{ route('login') }}" class="dui-link font-semibold text-primary">Volver a iniciar sesión</a>
        </p>
    </x-slot>
</x-guest-layout>
