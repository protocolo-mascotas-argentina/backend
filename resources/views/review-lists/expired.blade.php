@extends('layouts.landing')

@section('title', 'Lista vencida - Misión Mascota')

@push('head')
    <meta name="robots" content="noindex, nofollow">
@endpush

@section('content')

@include('landing.header')

<div class="bg-base-200 py-12">
    <div class="mx-auto flex max-w-xl flex-col gap-4 px-4 text-center">
        <h1 class="text-3xl font-bold">Esta lista ya no está disponible</h1>
        <p class="text-base-content/70">
            La lista {{ $reviewList->reference() }} venció. Si seguís buscando, tu publicación se sigue cruzando todos
            los días con las nuevas: no aflojes.
        </p>
        <div>
            <a href="{{ route('pet.matches.index') }}" class="dui-btn dui-btn-primary">Ver similitudes</a>
        </div>
    </div>
</div>
@endsection
