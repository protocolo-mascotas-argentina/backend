@extends('emails.calcos._layout')

@section('title', '¿Ya imprimiste tus calcos?')
@section('heading', '¿Ya imprimiste tus calcos?')
@section('cta', 'Contarnos en un minuto')

@section('content')
    <p>Hola {{ $package->user->name }},</p>

    <p>
        Hace unos días descargaste el paquete <strong>{{ $package->code() }}</strong> con los archivos para imprimir
        calcos de Misión Mascota. ¿Pudiste imprimirlas? ¿Dónde las pegaste?
    </p>

    <p>Saber dónde están las calcos nos ayuda a ver en qué barrios ya hay difusión y en cuáles todavía falta.</p>

    <p class="note">
        Si las pegaste en un comercio, podés registrarlo siguiendo las
        <a href="{{ $instructionsUrl }}">instrucciones para tus calcos</a>.
    </p>
@endsection
