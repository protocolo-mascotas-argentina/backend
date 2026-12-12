@extends('emails.credential._layout')

@section('title', 'Alguien consultó el IDM de tu mascota')
@section('heading', 'Movimiento en el IDM de ' . $credential->pet_name)
@section('cta', 'Ver la ficha')

@section('content')
    <p>Hola {{ $ownerName }},</p>

    @if ($isMessage)
        <p>Alguien escaneó el IDM de <strong>{{ $credential->pet_name }}</strong> y te dejó un mensaje:</p>

        <div class="card">
            @if ($reveal->finder_name)
                <div class="label">Quién escribe</div>
                <div class="value">{{ $reveal->finder_name }}</div>
            @endif

            @if ($reveal->finder_phone)
                <div class="label">Teléfono que dejó</div>
                <div class="value">{{ $reveal->finder_phone }}</div>
            @endif

            <div class="label">Mensaje</div>
            <div class="value" style="font-weight: 400; font-size: 15px;">{{ $reveal->message }}</div>
        </div>

        <p class="note">
            Tu ficha está en modo <strong>apagada</strong>: no vieron ningún dato tuyo.
        </p>
    @else
        <p>
            Alguien pidió ver tus datos de contacto desde el IDM de <strong>{{ $credential->pet_name }}</strong>
            el {{ $reveal->created_at->format('d/m/Y \a \l\a\s H:i') }}.
        </p>

        <p class="note">
            Registramos cada consulta. Si te llegan pedidos que no esperás, podés cambiar la ficha a
            «sólo comunidad» o «apagada» desde tu panel.
        </p>
    @endif
@endsection
