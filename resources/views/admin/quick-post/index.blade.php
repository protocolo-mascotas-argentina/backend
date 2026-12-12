@extends('layouts.dashboard')

@section('title', 'Publicación rápida - Misión Mascota')

@section('heading', 'Publicación rápida')
@section('subheading', 'Fotos, lugar, historia y teléfono: el aviso se publica en un minuto y se completa después')

@section('content')
    @include('admin._flash')

    <div>
        <a href="{{ route('admin.dashboard') }}" class="dui-btn dui-btn-ghost dui-btn-sm">← Volver al panel</a>
    </div>

    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        <x-dashboard.panel title="Publicados hoy">
            <p class="text-2xl font-bold">{{ $stats['publishedToday'] }}</p>
        </x-dashboard.panel>
        <x-dashboard.panel title="Últimos 7 días">
            <p class="text-2xl font-bold">{{ $stats['publishedWeek'] }}</p>
        </x-dashboard.panel>
        <x-dashboard.panel title="Esperando la cuenta">
            <p class="text-2xl font-bold">{{ $stats['waitingForAccount'] }}</p>
        </x-dashboard.panel>
        <x-dashboard.panel title="Abiertos sin enviar">
            <p class="text-2xl font-bold">{{ $stats['openDrafts'] }}</p>
        </x-dashboard.panel>
    </div>

    <x-dashboard.panel title="Probar" subtitle="El equipo puede usar el formulario aunque esté apagado.">
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('quick-post.lost') }}" class="dui-btn dui-btn-outline dui-btn-error dui-btn-sm">Perdido</a>
            <a href="{{ route('quick-post.found') }}" class="dui-btn dui-btn-outline dui-btn-success dui-btn-sm">Encontrado</a>
            <a href="{{ route('admin.form-funnel.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">Ver el embudo</a>
        </div>
    </x-dashboard.panel>

    <form action="{{ route('admin.quick-post.update') }}" method="POST" class="flex flex-col gap-6">
        @csrf
        @method('PUT')

        <x-dashboard.panel title="Ajustes" subtitle="Encendido, todos los botones de publicar perdido o encontrado llevan al formulario rápido; el asistente queda a un enlace.">
            <div class="flex flex-col gap-4">
                <x-dashboard.checkbox
                    name="enabled"
                    label="Publicación rápida encendida"
                    hint="Apagado, sólo el equipo la ve y los botones siguen llevando al asistente paso a paso."
                    :checked="$settings->enabled"
                    submit-false />

                <x-dashboard.checkbox
                    name="publish_before_verify"
                    label="Publicar antes de confirmar el e-mail"
                    hint="El aviso sale al momento y se oculta si no confirman el e-mail en 48 horas. Hasta confirmarlo no va a Instagram ni a Telegram. Apagado, publicar espera la confirmación."
                    :checked="$settings->publishBeforeVerify"
                    submit-false />

                <x-dashboard.input name="daily_limit" label="Avisos rápidos por cuenta y por día" type="number" min="1" max="20" required class="w-40" :value="$settings->dailyLimit" />
            </div>
        </x-dashboard.panel>

        <div>
            <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm">Guardar</button>
        </div>
    </form>
@endsection
