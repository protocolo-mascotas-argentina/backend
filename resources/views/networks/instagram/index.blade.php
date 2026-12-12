@extends('layouts.landing')


@section('content')

@include('landing.header')
<div class="bg-white py-4 sm:py-10">

    <div class="mx-auto lg:px-2">
        <div class="mx-auto text-center py-12">
            <h2 class="text-3xl py-4 font-bold tracking-tight text-gray-900 sm:text-4xl">Directorio de Redes de Difusión Existentes</h2>
            <p class="mt-2 text-lg leading-8 text-gray-600">Explorá nuestro directorio curado de redes de difusión en Instagram, para que puedas complementar la búsqueda que iniciaste en Misión Mascota.<br/>Las cuentas con el símbolo de verificación (<svg class="w-6 h-6 inline" viewBox="0 0 22 22" xmlns="http://www.w3.org/2000/svg"><path d="M20.396 11c-.018-.646-.215-1.275-.57-1.816-.354-.54-.852-.972-1.438-1.246.223-.607.27-1.264.14-1.897-.131-.634-.437-1.218-.882-1.687-.47-.445-1.053-.75-1.687-.882-.633-.13-1.29-.083-1.897.14-.273-.587-.704-1.086-1.245-1.44S11.647 1.62 11 1.604c-.646.017-1.273.213-1.813.568s-.969.854-1.24 1.44c-.608-.223-1.267-.272-1.902-.14-.635.13-1.22.436-1.69.882-.445.47-.749 1.055-.878 1.688-.13.633-.08 1.29.144 1.896-.587.274-1.087.705-1.443 1.245-.356.54-.555 1.17-.574 1.817.02.647.218 1.276.574 1.817.356.54.856.972 1.443 1.245-.224.606-.274 1.263-.144 1.896.13.634.433 1.218.877 1.688.47.443 1.054.747 1.687.878.633.132 1.29.084 1.897-.136.274.586.705 1.084 1.246 1.439.54.354 1.17.551 1.816.569.647-.016 1.276-.213 1.817-.567s.972-.854 1.245-1.44c.604.239 1.266.296 1.903.164.636-.132 1.22-.447 1.68-.907.46-.46.776-1.044.908-1.681s.075-1.299-.165-1.903c.586-.274 1.084-.705 1.439-1.246.354-.54.551-1.17.569-1.816zM9.662 14.85l-3.429-3.428 1.293-1.302 2.072 2.072 4.4-4.794 1.347 1.246z" fill="#1d9bf0"/></svg>) son aquellas con las que hemos tenido el privilegio de colaborar personalmente.</p>
            <p class="mt-2 mx-auto text-sm leading-8 text-indigo-600">Si administrás una cuenta o grupo de difusión de animales perdidos y encontrados, envianos un mensaje para agregarte en la lista.</p>
        </div>

        <div class="max-w-md mx-auto bg-white rounded-xl shadow-md overflow-hidden md:max-w-2xl">
            <div class="grid grid-cols-1 gap-4">
                @foreach($instagramAccounts as $instagramAccount)

                <div class="relative flex items-center space-x-3 rounded-lg border border-gray-300 bg-white px-6 py-5 shadow-sm focus-within:ring-2 focus-within:ring-indigo-500 focus-within:ring-offset-2 hover:border-gray-400">
                    <div class="flex-shrink-0">
                        <img class="h-24 w-24 rounded-full" src="{{ $instagramAccount->getProfileImageURL() }}" alt="Perfil de Instagram de {{ $instagramAccount->handle }}">
                    </div>
                    <div class="min-w-0 flex-1">
                        <a href="{{ $instagramAccount->getInstagramURL() }}" target="_ig_{{ $instagramAccount->handle }}" class="focus:outline-none">
                            <span class="absolute inset-0" aria-hidden="true"></span>
                            <p class="text-xl font-bold text-gray-900 flex items-center">
                                @if($instagramAccount->isVerified())
                                <span class="mr-2 text-blue-500" title="Cuenta Amiga">
                                    <svg class="w-6 h-6" viewBox="0 0 22 22" xmlns="http://www.w3.org/2000/svg"><path d="M20.396 11c-.018-.646-.215-1.275-.57-1.816-.354-.54-.852-.972-1.438-1.246.223-.607.27-1.264.14-1.897-.131-.634-.437-1.218-.882-1.687-.47-.445-1.053-.75-1.687-.882-.633-.13-1.29-.083-1.897.14-.273-.587-.704-1.086-1.245-1.44S11.647 1.62 11 1.604c-.646.017-1.273.213-1.813.568s-.969.854-1.24 1.44c-.608-.223-1.267-.272-1.902-.14-.635.13-1.22.436-1.69.882-.445.47-.749 1.055-.878 1.688-.13.633-.08 1.29.144 1.896-.587.274-1.087.705-1.443 1.245-.356.54-.555 1.17-.574 1.817.02.647.218 1.276.574 1.817.356.54.856.972 1.443 1.245-.224.606-.274 1.263-.144 1.896.13.634.433 1.218.877 1.688.47.443 1.054.747 1.687.878.633.132 1.29.084 1.897-.136.274.586.705 1.084 1.246 1.439.54.354 1.17.551 1.816.569.647-.016 1.276-.213 1.817-.567s.972-.854 1.245-1.44c.604.239 1.266.296 1.903.164.636-.132 1.22-.447 1.68-.907.46-.46.776-1.044.908-1.681s.075-1.299-.165-1.903c.586-.274 1.084-.705 1.439-1.246.354-.54.551-1.17.569-1.816zM9.662 14.85l-3.429-3.428 1.293-1.302 2.072 2.072 4.4-4.794 1.347 1.246z" fill="#1d9bf0"/></svg>
                                </span>
                                @endif
                                {{ $instagramAccount->name }}
                                <span class="ml-1 text-sm text-gray-400">({{ $instagramAccount->getFollowersCount() }})</span>
                            </p>
                            <p class="text-sm font-medium text-gray-900">&commat;{{ $instagramAccount->handle }}</p>
                            <p class="mt-4 text-sm text-gray-500">{{ $instagramAccount->description }}</p>
                        </a>
                    </div>
                </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
