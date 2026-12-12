@extends('emails.match-case._layout')

@section('title', 'Todavía esperamos tu respuesta')
@section('heading', 'La coincidencia sigue esperando')
@section('cta', 'Responder ahora')

@section('content')
    <p>Hola {{ $participant->displayName() }},</p>

    <p>
        Hace unos días te avisamos de una posible coincidencia entre
        <strong>{{ $matchCase->lostPet?->pet_name ?? 'una mascota perdida' }}</strong> y
        <strong>{{ $matchCase->foundPet?->pet_name ?? 'una mascota encontrada' }}</strong>,
        y todavía no nos diste tu respuesta.
    </p>

    <p>
        Con un clic alcanza: descartarla también nos ayuda, porque libera el caso y mejora
        las próximas comparaciones.
    </p>
@endsection
