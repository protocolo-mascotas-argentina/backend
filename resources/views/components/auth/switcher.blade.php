@props(['active'])

{{-- Login and register are separate pages; this makes the other one a tap away. --}}
<nav aria-label="Acceso" {{ $attributes->merge(['class' => 'mb-3 grid grid-cols-2 gap-1 rounded-xl border border-base-300 bg-base-100 p-1 shadow-sm']) }}>
    <a href="{{ route('login') }}"
       @if ($active === 'login') aria-current="page" @endif
       @class([
           'rounded-lg px-3 py-2 text-center text-sm font-semibold transition-colors',
           'bg-primary text-primary-content' => $active === 'login',
           'text-base-content/70 hover:bg-base-200 hover:text-base-content' => $active !== 'login',
       ])>
        Iniciar sesión
    </a>
    <a href="{{ route('register') }}"
       @if ($active === 'register') aria-current="page" @endif
       @class([
           'rounded-lg px-3 py-2 text-center text-sm font-semibold transition-colors',
           'bg-primary text-primary-content' => $active === 'register',
           'text-base-content/70 hover:bg-base-200 hover:text-base-content' => $active !== 'register',
       ])>
        Crear cuenta
    </a>
</nav>
