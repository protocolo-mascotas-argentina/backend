@extends('layouts.landing')

@section('title', "Carta de caminatas solidarias · {$pet->name}")

@section('content')

@include('landing.header')

<div class="mx-auto w-full max-w-2xl px-4 py-6 sm:py-10">

    <a href="{{ route('pet.profile', $pet) }}#caminatas" class="inline-flex items-center gap-1 text-sm text-base-content/60 hover:text-base-content">
        <svg class="h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M11.78 5.22a.75.75 0 0 1 0 1.06L8.06 10l3.72 3.72a.75.75 0 1 1-1.06 1.06l-4.25-4.25a.75.75 0 0 1 0-1.06l4.25-4.25a.75.75 0 0 1 1.06 0Z" clip-rule="evenodd" /></svg>
        Volver a la ficha
    </a>

    <p class="mt-4 text-xs font-semibold uppercase tracking-widest text-base-content/60">Caminatas solidarias</p>
    <h1 class="mt-1 text-2xl font-bold text-base-content sm:text-3xl">Carta para tu zona</h1>

    <div class="mt-4 flex flex-col gap-3 text-sm text-base-content/70 sm:text-base">
        <p>
            Imprimila y pegala al lado de tu folleto en veterinarias y pet shops. Invita a otras familias y vecinos del barrio a buscar juntos:
            <em>"¿Buscás a tu mascota? ¡Nosotros también!"</em>
        </p>
        <p>
            La carta no nombra a ninguna mascota. Trae una tabla en blanco para que cada familia anote a mano la suya con su código MMN, el número de caso de su publicación en Misión Mascota.
            Escribí también la de {{ $pet->name }}: <strong>{{ $pet->reference() }}</strong>.
        </p>
        <p>
            Tiene un espacio para que el comercio que la deja pegar firme y ponga su nombre, y dice hasta cuándo vale: {{ $validDays }} días desde que la imprimís.
        </p>
    </div>

    <form method="GET" action="{{ route('pet.search-walks.letter.download', $pet) }}" class="mt-6 rounded-xl border border-base-300 p-4">
        <label for="zona" class="text-sm font-semibold text-base-content">Barrio o localidad</label>
        <p class="mt-1 text-xs text-base-content/60">Lo completamos con la zona de tu publicación. Si la vas a pegar en otro barrio, cambialo. Dejalo vacío para una carta sin zona.</p>
        <input id="zona" name="zona" type="text" maxlength="60" value="{{ old('zona', $zone) }}"
               class="dui-input dui-input-bordered mt-2 w-full" placeholder="Ej.: Villa Crespo">
        @error('zona')
            <p class="mt-1 text-sm text-error">{{ $message }}</p>
        @enderror
        <button type="submit" class="dui-btn dui-btn-success mt-4">Descargar carta (PDF)</button>
    </form>
</div>
@endsection
