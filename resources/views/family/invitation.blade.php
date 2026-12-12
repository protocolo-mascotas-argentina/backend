@extends('layouts.landing')

@section('content')
    <main class="min-h-screen px-4 py-10 sm:py-16">
        <div class="mx-auto max-w-xl">
            <a href="{{ route('home') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-orange-600 dark:text-orange-400">
                Misión Mascota
            </a>

            @if (session('family_error'))
                <div class="mt-6 rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-800 dark:border-amber-700 dark:bg-amber-900/30 dark:text-amber-200">
                    {{ session('family_error') }}
                </div>
            @endif

            @if ($post === null)
                <h1 class="mt-4 text-3xl font-bold text-gray-900 dark:text-gray-100">Invitación no válida</h1>
                <p class="mt-2 text-gray-600 dark:text-gray-300">{{ $blocker }}</p>
            @else
                <h1 class="mt-4 text-3xl font-bold text-gray-900 dark:text-gray-100">
                    Te invitaron a buscar a {{ $post->petable?->name ?: 'esta mascota' }}
                </h1>
                <p class="mt-2 text-gray-600 dark:text-gray-300">
                    {{ $invitation->creator->name }} te invita a gestionar el aviso con su familia.
                </p>

                <div class="mt-6 flex items-center gap-4 rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-800">
                    @if ($post->getThumbnailURL())
                        <img src="{{ $post->getThumbnailURL() }}" alt="" class="h-20 w-20 rounded-lg object-cover">
                    @endif
                    <div class="text-sm text-gray-700 dark:text-gray-300">
                        <p class="font-semibold text-gray-900 dark:text-gray-100">{{ $post->petable?->name ?: 'Mascota sin nombre' }}</p>
                        <p>{{ $post->getPostTitle() }}</p>
                        <a href="{{ route('pet.profile', $post->petable_id) }}" class="text-orange-600 hover:underline dark:text-orange-400">Ver el aviso</a>
                    </div>
                </div>

                <ul class="mt-6 flex flex-col gap-2 text-sm text-gray-600 dark:text-gray-300">
                    <li>✓ Vas a poder editar el aviso, subir fotos y responder los mensajes.</li>
                    <li>✓ Vas a recibir en la campanita las novedades del caso.</li>
                    <li>✓ Podés dejar de gestionarlo cuando quieras.</li>
                </ul>

                @if ($blocker !== null)
                    <div class="mt-6 rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-800 dark:border-amber-700 dark:bg-amber-900/30 dark:text-amber-200" data-family-blocker>
                        {{ $blocker }}
                    </div>
                @elseauth
                    <div class="mt-8 flex flex-wrap gap-3">
                        <form method="POST" action="{{ $acceptUrl }}">
                            @csrf
                            <button type="submit" class="rounded-lg bg-orange-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-orange-700">Sumarme a la familia</button>
                        </form>
                        <form method="POST" action="{{ $declineUrl }}">
                            @csrf
                            <button type="submit" class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700">No, gracias</button>
                        </form>
                    </div>
                @else
                    <p class="mt-8 text-sm text-gray-600 dark:text-gray-300">Para sumarte necesitás una cuenta. Después de entrar volvés acá.</p>
                    <div class="mt-3 flex flex-wrap gap-3">
                        <a href="{{ route('register') }}" class="rounded-lg bg-orange-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-orange-700">Crear cuenta</a>
                        <a href="{{ route('login') }}" class="rounded-lg border border-gray-300 px-5 py-2.5 text-sm font-semibold text-gray-700 hover:bg-gray-50 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-700">Ya tengo cuenta</a>
                    </div>
                @endif
            @endif
        </div>
    </main>
@endsection
