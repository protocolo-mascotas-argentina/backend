@extends('emails.calcos._layout')

@section('title', 'Acceso aprobado')
@section('heading', 'Ya podés descargar los archivos')
@section('cta', 'Ir a los archivos para imprenta')

@section('content')
    <p>Hola {{ $accessRequest->user->name }},</p>

    <p>Aprobamos tu pedido de archivos para imprimir calcos de Misión Mascota. Gracias por sumarte a la difusión.</p>

    <table class="details">
        <tr>
            <td class="label">Modelos</td>
            <td>{{ $accessRequest->approvedModels->pluck('name')->implode(', ') }}</td>
        </tr>
        <tr>
            <td class="label">Disponible hasta</td>
            <td>{{ $accessRequest->approved_until->format('d/m/Y') }}</td>
        </tr>
    </table>

    @if($accessRequest->review_note)
        <p>{{ $accessRequest->review_note }}</p>
    @endif

    <p>
        Desde la página de archivos para imprenta vas a poder generar tu paquete: el PNG sin pérdida,
        el troquel y las instrucciones para la imprenta, con un código propio.
    </p>

    <p class="note">
        Los archivos son para difundir Misión Mascota: no se venden, no se modifican y no se comparten
        fuera de la imprenta que los imprime.
    </p>
@endsection
