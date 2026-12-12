@extends('emails.review-list._layout')

@section('title', 'Tu nuevo enlace')
@section('heading', 'Tu nuevo enlace')
@section('cta', 'Abrir la lista')

@section('content')
    <p>{{ $recipient->greeting() }}</p>

    <p>
        Nos pediste un enlace nuevo para revisar la lista <strong>{{ $reviewList->title }}</strong>.
        Con este vas a poder responder cada coincidencia y ver los datos de contacto de la otra familia.
    </p>

    <p class="note">Si no lo pediste vos, podés ignorar este correo.</p>
@endsection
