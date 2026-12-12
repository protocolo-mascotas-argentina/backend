@extends('layouts.dashboard')

@section('title', 'Velitas - Misión Mascota')

@section('heading', 'Velitas')
@section('subheading', 'La familia enciende una velita para decir "seguimos buscando"')

@section('content')
    @include('admin._flash')

    <div>
        <a href="{{ route('admin.dashboard') }}" class="dui-btn dui-btn-ghost dui-btn-sm">← Volver al panel</a>
    </div>

    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        <x-dashboard.panel title="Encendidas ahora">
            <p class="text-2xl font-bold">{{ $stats['litNow'] }}</p>
        </x-dashboard.panel>
        <x-dashboard.panel title="Casos con velitas">
            <p class="text-2xl font-bold">{{ $stats['casesLitNow'] }}</p>
        </x-dashboard.panel>
        <x-dashboard.panel title="Últimas 24 h">
            <p class="text-2xl font-bold">{{ $stats['lastDay'] }}</p>
        </x-dashboard.panel>
        <x-dashboard.panel title="En total">
            <p class="text-2xl font-bold">{{ $stats['total'] }}</p>
        </x-dashboard.panel>
    </div>

    <form action="{{ route('admin.velitas.update') }}" method="POST" class="flex flex-col gap-6">
        @csrf
        @method('PUT')

        <x-dashboard.panel title="Ajustes" subtitle="Cada velita encendida renueva el aviso si le corresponde y lo sube en el muro como mucho una vez por ventana.">
            <div class="flex flex-col gap-4">
                <x-dashboard.checkbox
                    name="enabled"
                    label="Velitas encendidas"
                    hint="Apagado, nadie ve ni enciende velitas y no se mandan avisos."
                    :checked="$settings->enabled"
                    submit-false />

                <x-dashboard.input name="burn_hours" label="Horas que dura cada velita" type="number" min="1" max="336" required class="w-40" :value="$settings->burnHours" />
                <x-dashboard.input name="cooldown_hours" label="Horas entre velitas de una misma persona" type="number" min="1" max="336" required class="w-40" :value="$settings->cooldownHours" />
                <x-dashboard.input name="bump_hours" label="Horas entre subidas del aviso en el muro" type="number" min="1" max="336" required class="w-40" :value="$settings->bumpHours" />
            </div>
        </x-dashboard.panel>

        <x-dashboard.panel title="Velitas de la red" subtitle="Cuando un caso publicado acá pasa de teléfono en teléfono, cada teléfono nuevo que cuenta enciende una velita de la red. Suben el caso en el muro aparte de las de la familia; nunca lo renuevan ni contestan seguimientos.">
            <div class="flex flex-col gap-4">
                <x-dashboard.checkbox
                    name="network_enabled"
                    label="Velitas de la red encendidas"
                    hint="Necesita también recibir constancias de la red en los ajustes de la app. Apagado, las constancias se guardan pero no encienden nada."
                    :checked="$settings->networkEnabled"
                    submit-false />

                <x-dashboard.input name="network_threshold" label="Teléfonos nuevos para subir el caso" type="number" min="1" max="100" required class="w-40" :value="$settings->networkThreshold" />
                <x-dashboard.input name="network_bump_hours" label="Horas entre subidas por la red" type="number" min="1" max="336" required class="w-40" :value="$settings->networkBumpHours" />
                <x-dashboard.input name="network_burn_hours" label="Horas que dura cada velita de la red" type="number" min="1" max="720" required class="w-40" :value="$settings->networkBurnHours" />
            </div>
        </x-dashboard.panel>

        <div>
            <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm">Guardar</button>
        </div>
    </form>
@endsection
