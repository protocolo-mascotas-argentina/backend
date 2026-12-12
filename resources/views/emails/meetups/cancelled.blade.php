@extends('emails.meetups._layout')

@section('title', 'Se canceló la charla')
@section('heading', 'Se canceló la charla')
@section('cta', 'Ver otras charlas')

@section('content')
    <p>Hola {{ $user->name }},</p>

    <p>
        Lamentamos avisarte que la charla <strong>{{ $meetup->title }}</strong>, prevista para el
        {{ $meetup->scheduleLabel() }}, fue cancelada.
    </p>

    @if ($meetup->cancellation_reason)
        <p class="note">Motivo: {{ $meetup->cancellation_reason }}</p>
    @endif

    <p>Gracias por tu interés. Pronto vamos a anunciar nuevas charlas.</p>
@endsection
