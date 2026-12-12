@extends('emails.review-list._layout')

@section('title', $recipient->headline())
@section('heading', $recipient->headline())
@section('cta', 'Responder y ver los contactos')

@section('content')
    <p>{{ $recipient->greeting() }}</p>

    <p>
        El equipo de Misión Mascota armó esta lista de publicaciones que se parecen a la tuya.
        Mirá las fotos con calma: <strong>{{ $recipient->isLostSide() ? 'vos sos quien mejor conoce a la mascota' : 'vos la viste en persona' }}</strong>.
    </p>

    @if ($reviewList->public_note)
        <p class="quote">{{ $reviewList->public_note }}</p>
    @endif

    @foreach ($cards as $card)
        <div class="entry">
            @if ($card->pictureUrl)
                <a href="{{ $actionUrl }}#par-{{ $card->entry->id }}">
                    <img class="picture" src="{{ $card->pictureUrl }}" alt="Foto de las dos mascotas, una al lado de la otra">
                </a>
            @endif
            <div class="body">
                @if ($card->entry->isSighting() && ! $recipient->isSeenSide())
                    <div class="sighting">
                        <strong>Avistaje: nadie retuvo a esta mascota</strong><br>
                        @if ($card->seenAgo())
                            <strong style="font-size: 15px;">Vista {{ $card->seenAgo() }}</strong>
                            ({{ $card->seenAt->format('d/m/Y H:i') }})<br>
                        @endif
                        Alguien la vio en la calle y nos avisó, pero no pudo resguardarla. No siempre podemos confirmar
                        la información recibida, por lo que recomendamos actuar con rapidez, pero también con criterio y
                        prudencia. Si creés que puede ser tu mascota, revisá la fecha y la zona en la página. Ante
                        cualquier duda, contactanos para recibir orientación.
                    </div>
                @endif

                @if (! $card->entry->isSighting() && ! $recipient->isFoundSide())
                    <div class="transit">
                        <strong>Mascota en tránsito</strong><br>
                        Misión Mascota hace todo lo posible por promover la retención y el tránsito responsable, pero no
                        puede garantizar que la mascota siga en tránsito: eso depende de la voluntad y las posibilidades
                        de cada persona que la tiene. Si creés que es tu mascota, contactala cuanto antes.
                    </div>
                @endif

                <div class="name">{{ $recipient->question() }}</div>

                @if (! $card->isOpen)
                    <p style="margin: 8px 0 0;"><span class="closed">{{ $card->closedLabel }}</span></p>
                @endif

                @if ($card->entry->note)
                    <p class="quote">{{ $card->entry->note }}</p>
                @endif

                @if (count($card->counterpart->photoUrls) > 1)
                    <table class="photos">
                        <tr>
                            @foreach ($card->counterpart->photoUrls as $photoUrl)
                                <td><img src="{{ $photoUrl }}" alt="Foto: {{ $card->counterpart->side }}"></td>
                            @endforeach
                        </tr>
                    </table>
                @endif

                @if ($card->isOpen)
                    <p style="margin: 14px 0 0;">
                        <a href="{{ $actionUrl }}#par-{{ $card->entry->id }}" class="button-secondary">Respondé acá</a>
                    </p>
                @endif
            </div>
        </div>
    @endforeach

    <p>
        Mirá primero las fotos: las mascotas perdidas pueden recorrer muchos kilómetros y aparecer días después.
        En la página vas a poder ver la fecha y la zona de cada publicación si las necesitás.
        Para cada coincidencia decinos si <strong>es la misma mascota</strong>, si <strong>no es la misma</strong>
        o si <strong>tenés dudas</strong>. Si las dos familias dicen que es la misma mascota, el equipo las acompaña
        enseguida para el reencuentro. Desde la página también podés ver los datos de contacto de la otra familia y
        escribirle directamente, sin esperar a nadie.
    </p>
@endsection
