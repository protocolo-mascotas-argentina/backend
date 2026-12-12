<x-guest-layout>
    <div class="mb-4 flex justify-center">
        <span class="flex h-14 w-14 items-center justify-center rounded-full bg-primary/10 text-primary">
            <svg class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75"/>
            </svg>
        </span>
    </div>

    <x-auth.heading title="Verificá tu email">
        ¡Gracias por registrarte! Para publicar y usar todas las herramientas necesitamos confirmar tu dirección de correo.
    </x-auth.heading>

    <div class="mb-4 rounded-xl border border-base-300 p-4 text-sm leading-6 text-base-content/80">
        <p>Lo enviamos a <strong class="break-all text-base-content">{{ $email }}</strong></p>

        <details class="group mt-2" @if (old('email')) open @endif>
            <summary class="cursor-pointer font-medium text-primary hover:underline">¿Está mal? Corregilo</summary>

            <form method="POST" action="{{ route('verification.email.update') }}" class="mt-3 flex flex-col gap-2 sm:flex-row">
                @csrf
                @method('patch')
                <label for="email" class="sr-only">Tu email</label>
                <input id="email" name="email" type="email" required autocomplete="email"
                    value="{{ old('email', $email) }}"
                    class="dui-input dui-input-bordered w-full">
                <button type="submit" class="dui-btn dui-btn-primary">Enviar acá</button>
            </form>
            <p class="mt-2 text-xs text-base-content/60">Te mandamos el enlace a la dirección nueva.</p>
        </details>
    </div>

    <ol class="mb-4 flex flex-col gap-3 text-sm leading-6 text-base-content/80">
        <li class="flex gap-3">
            <span class="flex h-6 w-6 flex-none items-center justify-center rounded-full bg-primary/10 text-xs font-bold text-primary">1</span>
            <div>
                Buscá el email de <strong class="text-base-content">{{ $fromName }}</strong>
                <span class="break-all">&lsaquo;{{ $fromAddress }}&rsaquo;</span>
                con el asunto <strong class="text-base-content">“{{ $subject }}”</strong>.
                Si tenés muchos emails, buscá <span class="break-all font-mono text-xs">{{ $fromAddress }}</span> en tu correo.
            </div>
        </li>
        <li class="flex gap-3">
            <span class="flex h-6 w-6 flex-none items-center justify-center rounded-full bg-primary/10 text-xs font-bold text-primary">2</span>
            <div>
                ¿No está? Revisá <strong class="text-base-content">Spam</strong> o <strong class="text-base-content">Correo no deseado</strong>,
                y en Gmail también las pestañas <strong class="text-base-content">Promociones</strong> y <strong class="text-base-content">Social</strong>.
                Si lo encontrás en spam, marcalo como “No es spam” y agreganos a tus contactos: así no te perdés los avisos de coincidencias.
            </div>
        </li>
        <li class="flex gap-3">
            <span class="flex h-6 w-6 flex-none items-center justify-center rounded-full bg-primary/10 text-xs font-bold text-primary">3</span>
            <div>Abrilo y hacé click en el enlace. Si todavía no llegó, pedí uno nuevo abajo.</div>
        </li>
    </ol>

    @if ($webmail)
        <a href="{{ $webmail['url'] }}" target="_blank" rel="noopener noreferrer" class="dui-btn dui-btn-outline dui-btn-block mb-4">
            Abrir {{ $webmail['label'] }}
        </a>
    @endif

    @if (session('status') == 'verification-link-sent')
        <div role="status" class="dui-alert dui-alert-success mb-4 text-sm">
            <svg class="h-5 w-5 flex-none" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
            </svg>
            <span>¡Email enviado! Revisá tu bandeja de entrada. El enlace de verificación expira en 60 minutos.</span>
        </div>
    @endif

    @if ($errors->has('email'))
        <div role="alert" class="dui-alert dui-alert-error mb-4 text-sm">
            <svg class="h-5 w-5 flex-none" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
            </svg>
            <span>{{ $errors->first('email') }}</span>
        </div>
    @endif

    <div class="mb-6 rounded-xl bg-base-200 p-4 text-sm leading-6 text-base-content/80">
        <strong class="text-base-content">¿No recibiste el email?</strong>
        Podés pedir uno nuevo con el botón de abajo. Por seguridad, solo se puede enviar un email cada 5 minutos.
    </div>

    <div class="flex flex-col gap-3">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit" class="dui-btn dui-btn-primary dui-btn-block text-base">Reenviar Email de Verificación</button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="dui-btn dui-btn-ghost dui-btn-block">Cerrar sesión</button>
        </form>
    </div>
</x-guest-layout>
