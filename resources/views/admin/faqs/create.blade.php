@extends('layouts.dashboard')

@section('title', 'Nueva pregunta frecuente - Misión Mascota')

@section('heading', 'Nueva pregunta frecuente')
@section('subheading', 'Se publica en la página de ayuda del sitio')

@section('content')
    @include('admin._flash')

    <div>
        <a href="{{ route('admin.faqs.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">
            ← Volver a preguntas frecuentes
        </a>
    </div>

    <x-dashboard.panel title="Pregunta y respuesta">
        <form action="{{ route('admin.faqs.store') }}" method="POST" class="flex flex-col gap-6">
            @csrf

            @include('admin.faqs._fields', ['faq' => null])

            <div class="flex justify-end gap-2 border-t border-base-300 pt-4">
                <a href="{{ route('admin.faqs.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">Cancelar</a>
                <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm">Crear pregunta</button>
            </div>
        </form>
    </x-dashboard.panel>
@endsection
