@extends('layouts.dashboard')

@section('title', 'Recordatorios de encontrados - Misión Mascota')

@section('heading', 'Recordatorios de encontrados')
@section('subheading', 'Publicaciones de mascotas encontradas que vencieron y el aviso que reciben quienes las cuidan')

@section('content')
    @include('admin._flash')

    <div>
        <a href="{{ route('admin.expiry-reminders.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">
            ← Ver recordatorios de perdidos
        </a>
    </div>

    @include('admin.expiry-reminders._panel', ['indexRoute' => 'admin.expiry-reminders.found-pets'])
@endsection
