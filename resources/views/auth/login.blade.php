<x-guest-layout>

    @push('head')
    <script @cspNonce src="{{ NoCaptcha::getJsLink(config('recaptcha.default_language', 'es')) }}" async defer></script>
    @endpush

    <x-slot name="before">
        <x-auth.switcher active="login" />
    </x-slot>

    @if ($publishingAction)
        <x-publishing-account-notice :action="$publishingAction" class="mb-4" />
    @endif

    <x-auth.heading title="Iniciá sesión">
        Seguí tus publicaciones y las posibles coincidencias con tu mascota.
    </x-auth.heading>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <x-auth.google-button>Continuar con Google</x-auth.google-button>
    <x-auth.terms-notice class="mt-2" />

    <x-auth.divider>o con tu email</x-auth.divider>

    <form method="POST" action="{{ route('login') }}" class="space-y-3">
        @csrf

        <x-auth.field name="email" label="Email" type="email" :value="old('email')" required autofocus autocomplete="username" />

        <x-auth.field name="password" label="Contraseña" type="password" required autocomplete="current-password">
            @if (Route::has('password.request'))
                <x-slot name="aside">
                    <a href="{{ route('password.request') }}" class="dui-link dui-link-hover text-sm font-medium text-primary">¿Olvidaste tu contraseña?</a>
                </x-slot>
            @endif
        </x-auth.field>

        <label for="remember_me" class="flex cursor-pointer items-center gap-2">
            {{-- Checked unless the person unticked it on a failed attempt: most come back from a phone. --}}
            <input id="remember_me" type="checkbox" name="remember" class="dui-checkbox dui-checkbox-primary dui-checkbox-sm" @checked(session()->hasOldInput() ? old('remember') : true)>
            <span class="text-sm text-base-content/80">Mantener la sesión iniciada</span>
        </label>

        @if ($showRecaptcha && config('recaptcha.enabled'))
            <div class="max-w-full overflow-x-auto">
                {!! NoCaptcha::display() !!}
                <x-input-error :messages="$errors->get('g-recaptcha-response')" class="mt-2" />
            </div>
        @endif

        <button type="submit" class="dui-btn dui-btn-primary dui-btn-block text-base">Ingresar</button>
    </form>

    <x-slot name="after">
        <p class="mt-4 text-center text-sm text-base-content/70">
            ¿No tenés cuenta?
            <a href="{{ route('register') }}" class="dui-link font-semibold text-primary">Creala gratis</a>
        </p>
    </x-slot>
</x-guest-layout>
