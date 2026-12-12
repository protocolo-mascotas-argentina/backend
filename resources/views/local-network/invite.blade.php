@extends('layouts.landing')

@section('content')
    <div class="max-w-2xl mx-auto py-12 px-4 sm:px-6 lg:px-8">
        @if (session('success'))
            <div class="mb-6 rounded-lg bg-green-100 px-4 py-3 text-green-800">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="mb-6 rounded-lg bg-red-100 px-4 py-3 text-red-800">{{ session('error') }}</div>
        @endif

        <div class="bg-white rounded-xl shadow p-8">
            <h1 class="text-2xl font-bold text-gray-900">Invitación a una Red Local</h1>
            <p class="mt-2 text-gray-600">
                Te invitaron a sumarte a la Red Local
                <strong>“{{ $network->name }}”</strong>@if ($network->area_label), en la zona de <strong>{{ $network->area_label }}</strong>@endif.
            </p>

            @if ($network->description)
                <p class="mt-4 text-gray-700">{{ $network->description }}</p>
            @endif

            <x-local-network.about class="mt-6" />

            @php($invite = $invite)

            <div class="mt-8">
                @if (! $invite->isPending())
                    <p class="text-gray-600">Esta invitación ya no está disponible (estado: {{ $invite->status->label() }}).</p>
                @elseif (auth()->check())
                    <div class="flex flex-wrap gap-3">
                        <form method="POST" action="{{ route('local-network.invite.accept', $invite->token) }}">
                            @csrf
                            <button type="submit"
                                class="px-5 py-2.5 bg-green-600 hover:bg-green-700 text-white font-medium rounded-lg">
                                Sí, quiero sumarme
                            </button>
                        </form>
                        <form method="POST" action="{{ route('local-network.invite.decline', $invite->token) }}">
                            @csrf
                            <button type="submit"
                                class="px-5 py-2.5 bg-gray-100 hover:bg-gray-200 text-gray-700 font-medium rounded-lg">
                                No por ahora
                            </button>
                        </form>
                    </div>
                @else
                    <p class="text-gray-600 mb-3">Para sumarte necesitás iniciar sesión con tu cuenta de Misión Mascota.</p>
                    <a href="{{ route('login') }}"
                        class="inline-block px-5 py-2.5 bg-green-600 hover:bg-green-700 text-white font-medium rounded-lg">
                        Iniciar sesión para continuar
                    </a>
                @endif
            </div>
        </div>
    </div>
@endsection
