@extends('layouts.landing')

@section('title', 'App del teléfono - Misión Mascota')

@section('content')

@include('landing.header')

<main class="min-h-screen bg-white px-4 py-10 dark:bg-gray-900">
    <div class="mx-auto max-w-xl">
        <div class="text-center">
            <h1 class="text-3xl font-extrabold tracking-tight text-gray-900 dark:text-white">App del teléfono</h1>
            <p class="mt-3 text-base text-gray-600 dark:text-gray-300">
                Vinculá la app de Misión Mascota a tu cuenta: los animales que veas en la calle y cargues en la app se publican acá al instante y a tu nombre, sin esperar que el equipo los revise.
            </p>
        </div>

        @if (session('status'))
            <p class="mt-6 rounded-lg bg-green-50 p-3 text-center text-sm font-medium text-green-800 dark:bg-green-950/40 dark:text-green-200">{{ session('status') }}</p>
        @endif

        @if ($skipsReview)
            <p class="mt-6 rounded-lg bg-indigo-50 p-3 text-center text-sm text-indigo-900 dark:bg-indigo-950/40 dark:text-indigo-100">Con tu cuenta, los avistajes de tus teléfonos vinculados se publican al instante.</p>
        @elseif ($whyNot)
            <p class="mt-6 rounded-lg bg-amber-50 p-3 text-center text-sm text-amber-900 dark:bg-amber-950/40 dark:text-amber-100">{{ $whyNot }} Mientras tanto, tus avistajes los revisa el equipo antes de mostrarlos (hasta {{ $hours }} h).</p>
        @endif

        <div class="mt-8 rounded-xl border border-gray-200 p-6 dark:border-gray-700">
            <ol class="flex list-decimal flex-col gap-2 pl-5 text-sm text-gray-700 dark:text-gray-300">
                <li>Pedí un código acá abajo. Sirve una sola vez, durante 10 minutos.</li>
                <li>En la app: Ajustes → Tu cuenta de misionmascota.org → Vincular. Escribí el código y un nombre para el teléfono.</li>
            </ol>
            <ul class="mt-4 flex flex-col gap-2 text-sm text-gray-700 dark:text-gray-300">
                <li>Sin cuenta, los avistajes de la app esperan que el equipo los revise (hasta {{ $hours }} h). Con tu cuenta salen al instante y quedan a tu nombre.</li>
                <li>Si el equipo rechaza un avistaje tuyo, por 30 días los siguientes vuelven a pasar por la revisión.</li>
                <li>El teléfono hace una clave solo para esto, que nunca sale de él ni va en los respaldos. Al mandar un avistaje firma con las dos claves, así que el sitio sabe que los avistajes de ese teléfono son tuyos.</li>
                @if ($isStaff)
                    <li>Como sos del equipo, en la app también vas a poder revisar los avistajes que llegan sin cuenta.</li>
                @endif
                <li>Hasta {{ $max }} teléfonos. Si perdés uno, desvinculalo acá.</li>
            </ul>

            <form method="POST" action="{{ route('app-link.store') }}" class="mt-6 text-center">
                @csrf
                <button type="submit" class="rounded-lg bg-indigo-600 px-6 py-3 text-sm font-bold text-white hover:bg-indigo-700">
                    Pedir un código
                </button>
            </form>
        </div>

        @if ($phones->isNotEmpty())
            <div class="mt-8">
                <h2 class="text-lg font-bold text-gray-900 dark:text-white">Teléfonos vinculados</h2>
                <ul class="mt-3 flex flex-col gap-2">
                    @foreach ($phones as $phone)
                        <li class="flex items-center justify-between gap-4 rounded-lg border border-gray-200 p-3 text-sm dark:border-gray-700">
                            <span class="text-gray-700 dark:text-gray-300">
                                <strong>{{ $phone->name }}</strong>
                                · vinculado el {{ $phone->created_at?->format('d/m/Y') }}
                                · {{ $phone->last_used_at ? 'usado por última vez el '.$phone->last_used_at->format('d/m/Y') : 'todavía sin usar' }}
                            </span>
                            <form method="POST" action="{{ route('app-link.destroy', $phone) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="font-semibold text-red-600 hover:underline dark:text-red-400">Desvincular</button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
</main>

@endsection
