@extends('emails.credential._layout')

@section('title', $headline)
@section('heading', $headline)
@section('cta', 'Renovar el IDM')

@section('content')
    <p>Hola {{ $ownerName }},</p>

    <p>{{ $intro }}</p>

    <div class="card">
        <div class="label">Mascota</div>
        <div class="value">{{ $credential->pet_name }}</div>

        <div class="label">Número de IDM</div>
        <div class="value">{{ $credential->reference() }}</div>

        <div class="label">Vence</div>
        <div class="value">{{ $credential->expires_at?->format('d/m/Y') }}</div>
    </div>

    <p class="note">
        Tenés {{ $graceDays }} días de gracia después del vencimiento: la ficha sigue online, marcada como vencida,
        y todos los datos se conservan. Si renovás dentro de ese plazo, la vigencia continúa desde la fecha original.
    </p>
@endsection
