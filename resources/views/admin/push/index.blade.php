@extends('layouts.dashboard')

@section('title', 'Avisos al celular - Misión Mascota')

@section('heading', 'Avisos al celular')
@section('subheading', 'Copia de la campanita en el celular o la compu, para quien lo active')

@section('content')
    @include('admin._flash')

    <div>
        <a href="{{ route('admin.dashboard') }}" class="dui-btn dui-btn-ghost dui-btn-sm">← Volver al panel</a>
    </div>

    @unless ($configured)
        <div class="dui-alert dui-alert-warning">
            <span>Faltan las claves VAPID (<code>VAPID_PUBLIC_KEY</code>, <code>VAPID_PRIVATE_KEY</code>, <code>VAPID_SUBJECT</code>). Generalas con <code>php artisan webpush:vapid</code> y cargalas en el entorno. Sin ellas no se ofrece ni se envía nada.</span>
        </div>
    @endunless

    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
        <x-dashboard.panel title="Dispositivos activos">
            <p class="text-2xl font-bold">{{ $stats['subscriptions'] }}</p>
            <p class="text-xs text-gray-500 dark:text-gray-400">{{ $stats['subscribers'] }} cuentas</p>
        </x-dashboard.panel>
        <x-dashboard.panel title="Enviados (7 días)">
            <p class="text-2xl font-bold">{{ $stats['sent'] }}</p>
            <p class="text-xs text-gray-500 dark:text-gray-400">{{ $stats['clicked'] }} abiertos</p>
        </x-dashboard.panel>
        <x-dashboard.panel title="Fallidos (7 días)">
            <p class="text-2xl font-bold">{{ $stats['failed'] }}</p>
            <p class="text-xs text-gray-500 dark:text-gray-400">{{ $stats['expired'] }} dispositivos vencidos</p>
        </x-dashboard.panel>
        <x-dashboard.panel title="Frenados por el tope (7 días)">
            <p class="text-2xl font-bold">{{ $stats['capped'] }}</p>
        </x-dashboard.panel>
    </div>

    <form action="{{ route('admin.push.update') }}" method="POST" class="flex flex-col gap-6">
        @csrf
        @method('PUT')

        <x-dashboard.panel title="Ajustes" subtitle="Cada aviso de la campanita que la persona eligió recibir en el celular sale también como notificación. Los mensajes de la bandeja avisan sin contenido.">
            <div class="flex flex-col gap-4">
                <x-dashboard.checkbox
                    name="enabled"
                    label="Avisos al celular encendidos"
                    hint="Apagado, solo el equipo (permiso sistema) puede activarlos y recibirlos, para probar."
                    :checked="$settings->enabled"
                    submit-false />

                <x-dashboard.input name="hourly_cap" label="Avisos por persona por hora" type="number" min="1" max="60" required class="w-40" :value="$settings->hourlyCap" hint="Pasado el tope, la campanita sigue recibiendo todo." />
            </div>
        </x-dashboard.panel>

        <div>
            <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm">Guardar</button>
        </div>
    </form>

    <x-dashboard.panel title="Probar en mis dispositivos" subtitle="Activá los avisos en este navegador y mandate una prueba.">
        <div class="flex flex-col gap-4">
            <x-push.opt-in-card context="panel" />

            <form action="{{ route('admin.push.test') }}" method="POST" class="flex items-center gap-3">
                @csrf
                <button type="submit" class="dui-btn dui-btn-outline dui-btn-sm" @disabled(! $configured)>Enviar prueba</button>
                <span class="text-sm text-gray-600 dark:text-gray-400">{{ $ownDevices }} {{ $ownDevices === 1 ? 'dispositivo activado' : 'dispositivos activados' }} en tu cuenta</span>
            </form>
        </div>
    </x-dashboard.panel>

    <x-dashboard.panel title="Últimos envíos" subtitle="Si un aviso no llega, acá queda lo que respondió el servicio del navegador. 401/403 suele ser un problema de claves VAPID; 404/410, un dispositivo vencido. En cola por mucho tiempo: falta el worker de la cola default o hay que reiniciarlo (queue:restart) después de cargar las claves.">
        @if ($recent->isEmpty())
            <x-dashboard.empty title="Todavía no se envió ningún aviso" />
        @else
            <div class="overflow-x-auto">
                <table class="dui-table dui-table-sm">
                    <thead>
                        <tr>
                            <th>Cuándo</th>
                            <th>Cuenta</th>
                            <th>Tipo</th>
                            <th>Estado</th>
                            <th>Dispositivos</th>
                            <th>Motivo</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recent as $delivery)
                            <tr>
                                <td class="whitespace-nowrap">{{ $delivery->created_at->diffForHumans() }}</td>
                                <td>{{ $delivery->user?->name ?? '#'.$delivery->user_id }}</td>
                                <td>{{ $delivery->type->label() }}</td>
                                <td>{{ $delivery->status->label() }}</td>
                                <td class="whitespace-nowrap">{{ $delivery->devices_sent }} ok · {{ $delivery->devices_failed }} error · {{ $delivery->devices_expired }} vencidos</td>
                                <td class="max-w-md break-words text-xs">{{ $delivery->failure_reason }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </x-dashboard.panel>
@endsection
