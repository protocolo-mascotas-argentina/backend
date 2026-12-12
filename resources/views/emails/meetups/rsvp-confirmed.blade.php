@extends('emails.meetups._layout')

@section('title', 'Te anotaste a la charla')
@section('heading', '¡Te anotaste a la charla!')
@section('cta', 'Ver la charla')

@section('content')
    <p>Hola {{ $user->name }},</p>

    <p>Gracias por sumarte. Te esperamos en <strong>{{ $meetup->title }}</strong>.</p>

    @include('emails.meetups._details')

    <p>
        Toda la coordinación de la charla pasa por el grupo de WhatsApp. Sumate para enterarte
        de novedades y hacer tus consultas:
    </p>

    <p style="text-align: center;">
        <a href="{{ $meetup->whatsapp_url }}" class="button-whatsapp">Unirme al grupo de WhatsApp</a>
    </p>

    <p class="note" style="text-align: center;">
        <a href="{{ $googleCalendarUrl }}">Agregar a Google Calendar</a>
        · También te adjuntamos el evento para tu calendario.
    </p>

    <p class="note">
        Si ya no podés venir, desanotate desde la página de la charla así liberás tu lugar.
    </p>
@endsection
