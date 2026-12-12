@extends('emails.credential._layout')

@section('title', $headline)
@section('heading', $headline)
@section('cta', 'Ver la ficha del IDM')

@section('content')
    <p>Hola {{ $ownerName }},</p>

    <p>{{ $intro }}</p>

    <div class="card">
        <div class="label">Mascota</div>
        <div class="value">{{ $credential->pet_name }}</div>

        <div class="label">Número de IDM</div>
        <div class="value">{{ $credential->reference() }}</div>

        <div class="label">Vigencia</div>
        <div class="value">
            @if ($credential->expires_at)
                hasta el {{ $credential->expires_at->format('d/m/Y') }} ({{ $credential->plan->label() }})
            @else
                sin vencimiento
            @endif
        </div>
    </div>

    <p>
        Descargá la credencial imprimible desde la ficha: trae el QR que lleva a esta misma página,
        para que quien encuentre a {{ $credential->pet_name }} pueda avisarte en el momento.
    </p>
@endsection

@section('after-cta')
    <p class="note" style="text-align: center;">
        Podés cambiar cuánto se ve de la ficha (pública, sólo comunidad o apagada) cuando quieras.
    </p>
@endsection
