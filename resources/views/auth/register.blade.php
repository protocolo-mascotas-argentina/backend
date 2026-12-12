<x-guest-layout>

    @push('head')
    <script @cspNonce src="{{ NoCaptcha::getJsLink(config('recaptcha.default_language', 'es')) }}" async defer></script>
    @endpush

    <x-slot name="before">
        <x-auth.switcher active="register" />
    </x-slot>

    @if ($publishingAction)
        <x-publishing-account-notice :action="$publishingAction" context="register" class="mb-4" />
    @endif

    <x-slot name="aside">
        <h2 class="text-lg font-bold text-base-content">Sumate a la red</h2>
        <ul class="mt-4 space-y-3 text-sm text-base-content/80">
            <x-auth.benefit>Publicá mascotas perdidas, encontradas o avistadas.</x-auth.benefit>
            <x-auth.benefit>Ves las posibles coincidencias en tu panel.</x-auth.benefit>
            <x-auth.benefit>Seguí tus casos desde un solo lugar.</x-auth.benefit>
        </ul>
    </x-slot>

    <x-auth.heading title="Creá tu cuenta gratis" class="mb-4">
        <span class="lg:hidden">Publicá, mirá coincidencias y seguí tus casos.</span>
    </x-auth.heading>

    <x-auth.google-button>Registrarme con Google</x-auth.google-button>

    <x-auth.divider>o con tu email</x-auth.divider>

    <form method="POST" action="{{ route('register') }}" class="space-y-3" x-data="{ password: '', confirmation: '' }">
        @csrf

        <x-auth.field name="name" label="Nombre" :value="old('name')" required autofocus autocomplete="name" />

        <x-auth.field name="email" label="Email" type="email" :value="old('email')" required autocomplete="username" />

        <div class="grid gap-3 sm:grid-cols-2">
            <x-auth.field name="password" label="Contraseña" type="password" required minlength="8" autocomplete="new-password" aria-describedby="password-hint" x-model="password">
                <x-slot name="hint">
                    <p id="password-hint" class="text-xs text-base-content/60">Mínimo 8 caracteres.</p>
                </x-slot>
            </x-auth.field>

            <x-auth.field name="password_confirmation" label="Repetir contraseña" type="password" required autocomplete="new-password" aria-describedby="password-mismatch" x-model="confirmation">
                <x-slot name="hint">
                    <p id="password-mismatch" x-cloak x-show="confirmation.length > 0 && confirmation !== password" class="text-xs text-error" role="status">
                        Las contraseñas no coinciden.
                    </p>
                </x-slot>
            </x-auth.field>
        </div>

        @if (config('recaptcha.enabled'))
            <div class="max-w-full overflow-x-auto">
                {!! NoCaptcha::display() !!}
                <x-input-error :messages="$errors->get('g-recaptcha-response')" class="mt-2" />
            </div>
        @endif

        <button type="submit" class="dui-btn dui-btn-primary dui-btn-block text-base">Crear mi cuenta</button>

        <x-auth.terms-notice />
    </form>

    <x-slot name="after">
        <p class="mt-4 text-center text-sm text-base-content/70">
            ¿Ya tenés cuenta?
            <a href="{{ route('login') }}" class="dui-link font-semibold text-primary">Iniciá sesión</a>
        </p>
    </x-slot>
</x-guest-layout>
