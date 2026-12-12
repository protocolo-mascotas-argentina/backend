@extends('emails.credential._layout')

@section('title', $petName . ' ya está en casa. Dejale su identificación')
@section('heading', $petName . ' volvió a casa')
@section('cta', 'Emitir el IDM de ' . $petName)

@section('content')
    @if ($photoUrl)
        <p style="text-align: center; margin: 0 0 20px;">
            <img src="{{ $photoUrl }}" alt="{{ $petName }}" width="96" height="96"
                 style="width: 96px; height: 96px; border-radius: 50%; object-fit: cover; display: inline-block;">
        </p>
    @endif

    <p>Hola {{ $ownerName }},</p>

    <p>
        Hace un tiempo nos avisaste que <strong>{{ $petName }}</strong> volvió a casa. Todavía nos dura la alegría:
        cada reencuentro es la razón por la que existe Misión Mascota.
    </p>

    <p>
        Ahora que están de nuevo juntos, hay algo lindo por hacer: dejar a {{ $petName }} identificada.
        El IDM es su documento, y trae:
    </p>

    <ul style="margin: 0 0 20px; padding-left: 20px;">
        <li>Una <strong>ficha web con código QR</strong>: quien la encuentre escanea y te contacta en el momento.</li>
        <li>Una <strong>credencial en PDF</strong>, frente y dorso, para llevar en el celular o compartir por WhatsApp.</li>
        <li>El <strong>aviso de extravío ya cargado</strong>: si alguna vez hace falta, sale publicado con un click.</li>
    </ul>

    <p>
        Es un servicio <strong>100% digital</strong>: no enviamos nada por correo ni hace falta ir a ningún lado.
        La ficha vive online y el PDF lo descargás vos. Si además querés imprimirlo para el collar o la heladera,
        podés hacerlo en cualquier kiosco, pero es opcional.
    </p>

    <p>
        El IDM es <strong>gratis</strong>, igual que publicar una mascota perdida o encontrada, buscar y recibir coincidencias.
    </p>

    <p>
        Ya tenemos todos los datos de {{ $petName }} de la publicación, así que el formulario te abre completo:
        sólo revisás y confirmás. Si todavía no tenés cuenta, la creás en el mismo paso y {{ $petName }} queda a tu nombre.
    </p>

    <p class="note">
        Es un documento extraoficial y arancelado. Este enlace es personal y vale {{ $linkDays }} días.
    </p>
@endsection

@section('after-cta')
    <p class="note" style="text-align: center;">
        <a href="{{ $landingUrl }}" style="color: #4f46e5;">¿Qué es el IDM?</a>
    </p>
@endsection
