@extends('layouts.admin')

@section('title', 'Vitrinas de coincidencias')

@section('content')
    <div class="container mx-auto p-6">
        <div class="mb-6 flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-2xl font-semibold text-gray-900 dark:text-gray-100">Vitrinas de coincidencias</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Casos reales que muestran en <a href="{{ route('how-it-works') }}#asi-buscamos" class="text-indigo-600 hover:underline dark:text-indigo-400" target="_blank">Cómo funciona</a> cómo el motor achica todas las publicaciones hasta unas pocas parecidas.
                    El armado queda congelado: la página no calcula nada. Armar un caso puede comparar fotos que todavía no tenían puntaje (con costo de IA, una sola vez).
                </p>
            </div>
        </div>

        <div class="mb-6">
            @include('admin._flash')
        </div>

        <form method="POST" action="{{ route('admin.matching-showcases.store') }}" class="mb-8 flex flex-col gap-3 rounded-lg bg-white p-4 shadow dark:bg-gray-800 sm:flex-row sm:items-end">
            @csrf
            <div class="flex-1">
                <label for="case" class="block text-sm font-medium text-gray-700 dark:text-gray-300">MMN del caso perdido</label>
                <input type="text" id="case" name="case" value="{{ old('case') }}" placeholder="MMN 1234"
                       class="mt-1 w-full rounded-md border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100">
                @error('case')
                    <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>
            <button type="submit" class="rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Usar como vitrina</button>
        </form>

        @if ($showcases->isEmpty())
            <p class="rounded-lg bg-white p-6 text-sm text-gray-500 shadow dark:bg-gray-800 dark:text-gray-400">Todavía no hay vitrinas. Elegí un caso con varias coincidencias en foto.</p>
        @else
            <div class="flex flex-col gap-4">
                @foreach ($showcases as $showcase)
                    <div class="rounded-lg bg-white p-4 shadow dark:bg-gray-800">
                        <div class="flex flex-col gap-4 lg:flex-row lg:items-start">
                            <div class="flex items-center gap-3 lg:w-64">
                                @if ($showcase->snapshot)
                                    <img src="{{ $showcase->snapshot['lost']['photo'] }}" alt="" class="h-14 w-14 rounded-lg object-cover">
                                @endif
                                <div>
                                    <div class="font-semibold text-gray-900 dark:text-gray-100">{{ $showcase->lostPet->petable?->name ?: $showcase->lostPet->pet_name }}</div>
                                    @if ($showcase->lostPet->petable)
                                        <a href="{{ route('pet.profile', $showcase->lostPet->petable) }}" target="_blank" class="text-xs text-indigo-600 hover:underline dark:text-indigo-400">{{ $showcase->lostPet->petable->reference() }}</a>
                                    @endif
                                    <div class="mt-1">
                                        @switch($showcase->adminStatus())
                                            @case('building')
                                                <span class="rounded-full bg-blue-100 px-2 py-0.5 text-xs font-semibold text-blue-800 dark:bg-blue-900/40 dark:text-blue-200">Armando…</span>
                                                @break
                                            @case('error')
                                                <span class="rounded-full bg-red-100 px-2 py-0.5 text-xs font-semibold text-red-800 dark:bg-red-900/40 dark:text-red-200">Error</span>
                                                @break
                                            @case('stale')
                                                <span class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-800 dark:bg-amber-900/40 dark:text-amber-200">Desactualizada</span>
                                                @break
                                            @case('published')
                                                <span class="rounded-full bg-green-100 px-2 py-0.5 text-xs font-semibold text-green-800 dark:bg-green-900/40 dark:text-green-200">Publicada</span>
                                                @break
                                            @case('ready')
                                                <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-semibold text-gray-700 dark:bg-gray-700 dark:text-gray-200">Lista, sin publicar</span>
                                                @break
                                            @case('unpublishable')
                                                <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-semibold text-gray-700 dark:bg-gray-700 dark:text-gray-200">Poco ilustrativa</span>
                                                @break
                                            @default
                                                <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs font-semibold text-gray-700 dark:bg-gray-700 dark:text-gray-200">En cola</span>
                                        @endswitch
                                    </div>
                                </div>
                            </div>

                            <div class="flex-1 text-sm">
                                @if ($showcase->build_error)
                                    <p class="text-red-600 dark:text-red-400">{{ $showcase->build_error }}</p>
                                @endif
                                @if ($showcase->stale_reason)
                                    <p class="text-amber-700 dark:text-amber-300">{{ $showcase->stale_reason }} Reconstruila para volver a publicarla.</p>
                                @endif
                                @if ($showcase->snapshot)
                                    <div class="flex flex-wrap items-center gap-2 text-gray-700 dark:text-gray-300">
                                        @foreach ($showcase->snapshot['stages'] as $stage)
                                            <span class="rounded bg-gray-100 px-2 py-1 text-xs dark:bg-gray-700">{{ $stage['label'] }}: <strong>{{ number_format($stage['survivors'], 0, ',', '.') }}</strong></span>
                                        @endforeach
                                    </div>
                                    @if (! empty($showcase->warnings))
                                        <ul class="mt-2 list-disc pl-5 text-xs text-gray-500 dark:text-gray-400">
                                            @foreach ($showcase->warnings as $warning)
                                                <li>{{ $warning }}</li>
                                            @endforeach
                                        </ul>
                                    @endif
                                    <p class="mt-2 text-xs text-gray-400">Armada {{ $showcase->built_at?->diffForHumans() }}</p>
                                @endif
                            </div>

                            <div class="flex flex-col gap-2 text-sm lg:w-72">
                                <form method="POST" action="{{ route('admin.matching-showcases.update', $showcase) }}" class="flex items-center gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <label class="text-xs text-gray-500 dark:text-gray-400" for="position-{{ $showcase->id }}">Orden</label>
                                    <input type="number" min="0" max="999" id="position-{{ $showcase->id }}" name="position" value="{{ $showcase->position }}"
                                           class="w-20 rounded-md border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-900 dark:text-gray-100">
                                    <button type="submit" class="text-xs text-indigo-600 hover:underline dark:text-indigo-400">Guardar</button>
                                </form>

                                <form method="POST" action="{{ route('admin.matching-showcases.update', $showcase) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="owner_consulted" value="{{ $showcase->owner_consulted ? 0 : 1 }}">
                                    <button type="submit" class="text-left text-xs text-gray-700 hover:underline dark:text-gray-300">
                                        {{ $showcase->owner_consulted ? '☑ Dueño consultado (se muestran enlaces)' : '☐ Dueño consultado: no (sin enlaces)' }}
                                    </button>
                                </form>

                                <div class="flex flex-wrap gap-2">
                                    <form method="POST" action="{{ route('admin.matching-showcases.update', $showcase) }}">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="published" value="{{ $showcase->isPublished() ? 0 : 1 }}">
                                        <button type="submit" @class([
                                            'rounded-md px-3 py-1 text-xs font-semibold',
                                            'bg-gray-200 text-gray-800 hover:bg-gray-300 dark:bg-gray-700 dark:text-gray-100' => $showcase->isPublished(),
                                            'bg-green-600 text-white hover:bg-green-700 disabled:opacity-40' => ! $showcase->isPublished(),
                                        ]) @disabled(! $showcase->isPublished() && ! $showcase->isPublishable())>
                                            {{ $showcase->isPublished() ? 'Despublicar' : 'Publicar' }}
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.matching-showcases.rebuild', $showcase) }}">
                                        @csrf
                                        <button type="submit" class="rounded-md bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700 hover:bg-indigo-100 dark:bg-indigo-900/30 dark:text-indigo-300">Reconstruir</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.matching-showcases.destroy', $showcase) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-md px-3 py-1 text-xs font-semibold text-red-600 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-900/20">Eliminar</button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
@endsection
