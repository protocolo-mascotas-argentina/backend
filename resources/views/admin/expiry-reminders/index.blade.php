@extends('layouts.dashboard')

@section('title', 'Recordatorios de expiración - Misión Mascota')

@section('heading', 'Recordatorios de expiración')
@section('subheading', 'Publicaciones de mascotas perdidas que vencieron y el aviso que reciben sus familias')

@section('content')
    @include('admin._flash')

    <div>
        <a href="{{ route('admin.expiry-reminders.found-pets') }}" class="dui-btn dui-btn-ghost dui-btn-sm">
            Ver recordatorios de encontrados →
        </a>
    </div>

    @include('admin.expiry-reminders._panel', ['indexRoute' => 'admin.expiry-reminders.index'])
@endsection
