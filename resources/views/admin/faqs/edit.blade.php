@extends('layouts.dashboard')

@section('title', 'Editar pregunta frecuente - Misión Mascota')

@section('heading', 'Editar pregunta frecuente')
@section('subheading', 'Posición #'.$faq->position.($faq->display_front ? ' · visible en el sitio' : ' · oculta'))

@section('content')
    @include('admin._flash')

    <div>
        <a href="{{ route('admin.faqs.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">
            ← Volver a preguntas frecuentes
        </a>
    </div>

    <x-dashboard.panel title="Pregunta y respuesta">
        <form action="{{ route('admin.faqs.update', $faq) }}" method="POST" class="flex flex-col gap-6">
            @csrf
            @method('PUT')

            @include('admin.faqs._fields', ['faq' => $faq])

            <div class="flex justify-end gap-2 border-t border-base-300 pt-4">
                <a href="{{ route('admin.faqs.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">Cancelar</a>
                <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm">Guardar cambios</button>
            </div>
        </form>
    </x-dashboard.panel>

    <x-dashboard.panel title="Eliminar" subtitle="La pregunta deja de mostrarse en el sitio de inmediato">
        <form action="{{ route('admin.faqs.destroy', $faq) }}" method="POST"
              data-confirm="¿Seguro que querés eliminar esta pregunta frecuente?">
            @csrf
            @method('DELETE')
            <button type="submit" class="dui-btn dui-btn-error dui-btn-sm">Eliminar pregunta</button>
        </form>
    </x-dashboard.panel>
@endsection
