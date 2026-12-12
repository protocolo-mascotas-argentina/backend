<x-guest-layout>
    <x-auth.heading title="Confirmá tu contraseña">
        Es una sección protegida. Ingresá tu contraseña para continuar.
    </x-auth.heading>

    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-3">
        @csrf

        <x-auth.field name="password" label="Contraseña" type="password" required autofocus autocomplete="current-password" />

        <button type="submit" class="dui-btn dui-btn-primary dui-btn-block text-base">Confirmar</button>
    </form>
</x-guest-layout>
