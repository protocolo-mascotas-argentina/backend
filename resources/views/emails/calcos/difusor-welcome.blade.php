@extends('emails.calcos._layout')

@section('title', 'Gracias por sumarte a la difusión')
@section('heading', 'Gracias por llevar las calcos a tu barrio')
@section('cta', 'Ver la guía completa')

@section('content')
    <p>Hola {{ $difusor->user->name }},</p>

    <p>Te anotamos como difusor/a en <strong>{{ $difusor->area() }}</strong>. Esto es lo esencial:</p>

    <p><strong>Qué decir al entrar a un local</strong><br>
        «Hola, colaboro con Misión Mascota, un sitio gratuito donde se publican mascotas perdidas y encontradas.
        ¿Te puedo dejar una calco para la vidriera? Así quien pierda o encuentre una mascota sabe dónde buscar.»</p>

    <p><strong>Siempre</strong> con el permiso del responsable del local, y nunca en espacio público
        (postes, paredes, carteles). No se cobra nada, ni al local ni a vos.</p>

    <p><strong>Cuando pegues una calco</strong>, registrá el local desde la página de difusión
        (o pedile al responsable que lo registre). Así llevamos la cuenta de los puntos de difusión
        y les agradecemos en redes.</p>

    @if($difusor->needs_calcos)
        <p>Nos contaste que necesitás calcos. Vemos cada caso según la zona y las calcos que tengamos; si podemos ayudarte, te escribimos.</p>
    @endif
@endsection
