@extends('layouts.landing')

@section('title', 'Conectar la extensión - Misión Mascota')

@section('content')

@include('landing.header')

<main class="min-h-screen bg-white px-4 py-10 dark:bg-gray-900">
    <div class="mx-auto max-w-xl">
        <div class="text-center">
            <span class="inline-flex items-center rounded-full bg-amber-100 px-3 py-1 text-xs font-bold uppercase tracking-wider text-amber-800 dark:bg-amber-900/40 dark:text-amber-200">Beta</span>
            <h1 class="mt-3 text-3xl font-extrabold tracking-tight text-gray-900 dark:text-white">Conectar la extensión del navegador</h1>
            <p class="mt-3 text-base text-gray-600 dark:text-gray-300">
                Con la extensión hacés clic derecho sobre la foto de una mascota en Facebook (o en cualquier página) y la buscamos entre las publicaciones activas de Misión Mascota.
            </p>
        </div>

        @if (session('status'))
            <p class="mt-6 rounded-lg bg-green-50 p-3 text-center text-sm font-medium text-green-800 dark:bg-green-950/40 dark:text-green-200">{{ session('status') }}</p>
        @endif

        <div class="mt-8 rounded-xl border border-gray-200 p-6 dark:border-gray-700">
            <ul class="flex flex-col gap-2 text-sm text-gray-700 dark:text-gray-300">
                <li>La extensión busca como si fueras vos: usa los mismos créditos y búsquedas del mes que en la web.</li>
                <li>Sólo puede hacer búsquedas por foto y ver sus resultados. No publica, no lee tus mensajes ni tus datos de contacto.</li>
                <li>Las fotos que mandes quedan guardadas en privado unos días, como en la búsqueda de la web.</li>
            </ul>

            <form method="POST" action="{{ route('extension.connect.store') }}" class="mt-6 text-center">
                @csrf
                <button type="submit" data-extension-connect
                        class="rounded-lg bg-indigo-600 px-6 py-3 text-sm font-bold text-white hover:bg-indigo-700">
                    Conectar este navegador
                </button>
            </form>
        </div>

        @if ($connections->isNotEmpty())
            <div class="mt-8">
                <h2 class="text-lg font-bold text-gray-900 dark:text-white">Navegadores conectados</h2>
                <ul class="mt-3 flex flex-col gap-2">
                    @foreach ($connections as $connection)
                        <li class="flex items-center justify-between gap-4 rounded-lg border border-gray-200 p-3 text-sm dark:border-gray-700">
                            <span class="text-gray-700 dark:text-gray-300">
                                Conectado el {{ $connection->created_at->format('d/m/Y') }}
                                · {{ $connection->last_used_at ? 'usado por última vez el '.$connection->last_used_at->format('d/m/Y') : 'todavía sin usar' }}
                            </span>
                            <form method="POST" action="{{ route('extension.connect.destroy', $connection->id) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="font-semibold text-red-600 hover:underline dark:text-red-400">Desconectar</button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
</main>

@endsection
