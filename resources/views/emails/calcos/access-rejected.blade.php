@extends('emails.calcos._layout')

@section('title', 'Tu pedido de archivos')
@section('heading', 'Sobre tu pedido de archivos')
@section('cta', 'Ver los packs de calcos')

@section('content')
    <p>Hola {{ $accessRequest->user->name }},</p>

    <p>Revisamos tu pedido de archivos para imprimir calcos y esta vez no pudimos aprobarlo.</p>

    <p><strong>Motivo:</strong> {{ $accessRequest->review_note }}</p>

    <p>
        Si querés, podés volver a pedirlo con más detalles desde la página de archivos para imprenta,
        o recibir calcos impresas con uno de nuestros packs.
    </p>
@endsection
