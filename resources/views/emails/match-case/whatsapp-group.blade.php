@extends('emails.match-case._layout')

@section('title', 'Grupo de WhatsApp para coordinar')
@section('heading', 'Creamos un grupo para coordinar')
@section('cta', 'Ver el caso')

@section('content')
    <p>Hola {{ $participant->displayName() }},</p>

    <p>
        Para que puedan coordinar más rápido la verificación, el equipo de Misión Mascota
        creó un grupo de WhatsApp con las dos partes.
    </p>

    <p style="text-align: center;">
        <a href="{{ $matchCase->whatsapp_group_url }}" class="button-primary" style="background-color:#16a34a;">
            Entrar al grupo de WhatsApp
        </a>
    </p>

    <p class="note">
        Un moderador acompaña el grupo. Nunca compartas datos bancarios ni pagues por
        recuperar una mascota: si te lo piden, avisanos.
    </p>
@endsection
