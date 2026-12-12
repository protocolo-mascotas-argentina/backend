@extends('emails.match-case._layout')

@section('title', $reunited ? 'Confirmamos el reencuentro' : 'Cerramos esta coincidencia')
@section('heading', $reunited ? '¡Confirmamos el reencuentro!' : 'Cerramos esta coincidencia')
@section('cta', $reunited ? 'Ver la publicación' : 'Ver mi publicación')

@section('content')
    <p>Hola {{ $participant->displayName() }},</p>

    @if ($reunited)
        <p>
            Confirmamos el reencuentro entre
            <strong>{{ $matchCase->lostPet?->pet_name ?? 'la mascota perdida' }}</strong> y
            <strong>{{ $matchCase->foundPet?->pet_name ?? 'la mascota encontrada' }}</strong>.
            Cerramos las dos publicaciones y el caso queda terminado.
        </p>

        <p>
            Gracias por acompañar el proceso hasta el final. Si querés, contanos cómo fue el
            reencuentro: esas historias son las que sostienen a las familias que todavía están
            buscando.
        </p>
    @else
        <p>
            Revisamos la posible coincidencia entre
            <strong>{{ $matchCase->lostPet?->pet_name ?? 'una mascota perdida' }}</strong> y
            <strong>{{ $matchCase->foundPet?->pet_name ?? 'una mascota encontrada' }}</strong>
            con la información que nos dieron las dos partes, y la cerramos.
        </p>

        @if ($matchCase->close_reason)
            <p class="note">Motivo: {{ $matchCase->close_reason->label() }}.</p>
        @endif

        <p>
            <strong>Que esta pista no haya sido la buena no significa que la búsqueda termine acá.</strong>
            Tu publicación sigue activa y el motor la vuelve a cruzar todos los días con cada mascota
            nueva que se publica en Misión Mascota. Muchos reencuentros llegaron semanas después de
            varias coincidencias descartadas.
        </p>

        <p>
            Seguimos buscando con vos. No aflojes.
        </p>
    @endif
@endsection
