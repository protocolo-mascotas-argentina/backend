@extends('layouts.landing')

@section('title', 'Sumate a ' . $network->name)

@push('head')
    @if ($network->isForming())
        <meta name="robots" content="noindex, nofollow">
    @endif
    @if (config('recaptcha.enabled'))
        <script @cspNonce src="{{ NoCaptcha::getJsLink(config('recaptcha.default_language', 'es')) }}" async defer></script>
    @endif
@endpush

@section('content')
@include('landing.header')

<section class="bg-gray-50 dark:bg-gray-900 py-10">
    <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="rounded-2xl bg-white dark:bg-gray-800 shadow p-6 sm:p-8">
            @if ($referrerFirstName)
                <p class="text-sm font-medium text-green-700 dark:text-green-400">{{ $referrerFirstName }} te invita</p>
            @endif
            <h1 class="mt-1 text-2xl sm:text-3xl font-extrabold text-gray-900 dark:text-white">Sumate a {{ $network->name }}</h1>
            <p class="mt-2 text-gray-600 dark:text-gray-300">
                Vecinos de {{ $network->area_label ?? 'la zona' }} que se ayudan a encontrar mascotas. Cada ayuda es una misión chica, cuando puedas.
            </p>

            @if ($cases->isNotEmpty())
                <div class="mt-5">
                    <p class="text-sm font-semibold text-gray-800 dark:text-gray-100">Casos de la red ahora</p>
                    <div class="mt-2 flex flex-wrap gap-2">
                        @foreach ($cases as $casePet)
                            <a href="{{ route('pet.profile', $casePet) }}" class="inline-flex items-center gap-2 rounded-full border border-gray-200 dark:border-gray-700 px-3 py-1 text-sm text-gray-700 dark:text-gray-200 hover:border-green-400">
                                {{ $casePet->name ?? 'Mascota' }} <span class="text-xs text-gray-500 dark:text-gray-400">{{ $casePet->reference() }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif

            <form method="POST" action="{{ route('local-network.join.store', $network) }}" class="mt-6 space-y-4">
                @csrf
                @if ($referralCode)
                    <input type="hidden" name="ref" value="{{ $referralCode }}">
                @endif

                @guest
                    <div>
                        <label for="name" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Tu nombre</label>
                        <input id="name" name="name" type="text" value="{{ old('name') }}" required autocomplete="given-name"
                            class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm">
                        @error('name') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="email" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Tu email</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="email"
                            class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm">
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Te creamos una cuenta y te mandamos un email para confirmarla. No compartimos tu email con nadie de la red.</p>
                        @error('email') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                    </div>
                    @if (config('recaptcha.enabled'))
                        <div class="max-w-full overflow-x-auto">
                            {!! NoCaptcha::display() !!}
                            @error('g-recaptcha-response') <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                        </div>
                    @endif
                @endguest

                <button type="submit" class="w-full px-6 py-3 bg-green-600 hover:bg-green-700 text-white font-semibold rounded-lg">
                    Quiero sumarme
                </button>

                @guest
                    <p class="text-center text-sm text-gray-500 dark:text-gray-400">
                        ¿Ya tenés cuenta? <a href="{{ route('login') }}" class="font-medium text-green-700 dark:text-green-400 underline">Iniciá sesión</a>
                    </p>
                @endguest
            </form>
        </div>

        <x-local-network.about class="mt-6" title="Cómo funciona" />
    </div>
</section>
@endsection
