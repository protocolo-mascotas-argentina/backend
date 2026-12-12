@props(['action', 'context' => 'login'])

{{-- Shown to a family that clicked "publicar" and got bounced to an auth screen instead. --}}
<div {{ $attributes->merge(['class' => 'flex items-start gap-2 rounded-lg bg-amber-50 px-4 py-3 text-left text-sm leading-6 text-amber-900 dark:bg-amber-900/20 dark:text-amber-200']) }}>
    <svg class="mt-0.5 h-5 w-5 flex-none text-amber-600 dark:text-amber-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25h1.5v4.5m-1.5 0h3m-3.75-9.75h.008v.008h-.008V6.75Zm.375 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0ZM21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
    </svg>

    <span>
        <strong>Necesitás una cuenta para publicar.</strong>

        @if ($context === 'register')
            {{-- Registering by email leaves them unverified, and the form asks for a
                 verified account. The intended destination survives until they click
                 the verification link, so the trip back is real. --}}
            Creá la tuya, verificá tu email y volvés directo al formulario para {{ $action }}. Es sin cargo.
        @else
            Iniciá sesión y te llevamos de vuelta al formulario para {{ $action }}.
            ¿Todavía no tenés cuenta?
            <a href="{{ route('register') }}" class="font-semibold underline">Registrate</a>, es sin cargo.
        @endif
    </span>
</div>
