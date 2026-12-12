@extends('emails.meetups._layout')

@section('title', 'Cambios en la charla')
@section('heading', 'Hubo cambios en la charla')
@section('cta', 'Ver la charla')

@section('content')
    <p>Hola {{ $user->name }},</p>

    <p>
        Te avisamos que cambió {{ implode(', ', $changedLabels) }} de la charla
        <strong>{{ $meetup->title }}</strong>, a la que te anotaste. Así queda:
    </p>

    @include('emails.meetups._details')

    <p class="note">
        Si con estos cambios ya no podés venir, desanotate desde la página de la charla así
        liberás tu lugar.
    </p>
@endsection
