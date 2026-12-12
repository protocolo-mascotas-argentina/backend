@extends('layouts.landing')

@section('title', 'Tu enlace venció - Misión Mascota')

@push('head')
    <meta name="robots" content="noindex, nofollow">
@endpush

@section('content')

@include('landing.header')

<div class="bg-base-200 py-12">
    <div class="mx-auto flex max-w-xl flex-col gap-4 px-4 text-center">
        @include('admin._flash')

        <h1 class="text-3xl font-bold">Tu enlace venció</h1>
        <p class="text-base-content/70">
            Para cuidar los datos de contacto de las familias, los enlaces de la lista {{ $reviewList->reference() }}
            duran {{ $linkDays }} {{ $linkDays === 1 ? 'día' : 'días' }}. Pedí uno nuevo y te lo mandamos al correo que tenemos registrado.
        </p>
        <form method="POST" action="{{ route('review-lists.recipient.request-link', [$reviewList, $recipient]) }}">
            @csrf
            <button type="submit" class="dui-btn dui-btn-primary">Pedí un enlace nuevo</button>
        </form>
    </div>
</div>
@endsection
