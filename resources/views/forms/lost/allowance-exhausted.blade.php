@extends('layouts.landing')

@section('title', 'Ya publicaste un caso')

@section('content')

@include('landing.header')

<div class="max-w-xl mx-auto px-4 py-10">
    <div class="dui-card bg-base-100 shadow-md">
        <div class="dui-card-body items-center text-center gap-4">
            <h1 class="text-2xl font-bold text-base-content">Ya publicaste un caso con tu cuenta</h1>

            <p class="text-base-content/80">
                Cada cuenta puede publicar un caso de mascota perdida, así evitamos que el mismo caso se publique dos veces.
                Si necesitás publicar otro, escribinos y lo habilitamos.
            </p>

            <div class="flex flex-col sm:flex-row gap-3 w-full justify-center">
                @if(config('biz.whatsapp_support_phone'))
                <a href="https://wa.me/{{ config('biz.whatsapp_support_phone') }}?text={{ urlencode('Hola, necesito publicar otro caso de mascota perdida.') }}"
                   target="_blank" rel="noopener"
                   class="dui-btn dui-btn-success">
                    Escribinos por WhatsApp
                </a>
                @endif

                <a href="{{ route('dashboard') }}" class="dui-btn dui-btn-ghost">Ver mis publicaciones</a>
            </div>
        </div>
    </div>
</div>

@endsection
