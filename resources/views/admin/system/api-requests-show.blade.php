@extends('layouts.dashboard')

@section('title', 'Pedido #'.$apiRequest->id.' - Misión Mascota')

@section('heading', $apiRequest->method.' /'.$apiRequest->path)
@section('subheading', $apiRequest->surface->label().' · '.$apiRequest->created_at->format('d/m/Y H:i:s'))

@section('content')
    <div>
        <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('admin.system.api.requests') }}" class="dui-btn dui-btn-ghost dui-btn-sm">← Volver</a>
    </div>

    <x-dashboard.panel title="Pedido">
        <dl class="grid grid-cols-1 gap-x-6 gap-y-2 p-4 text-sm sm:grid-cols-[max-content_1fr]">
            <dt class="text-base-content/60">Estado</dt>
            <dd @class(['font-mono font-semibold', 'text-error' => $apiRequest->status >= 500, 'text-warning' => $apiRequest->status >= 400 && $apiRequest->status < 500])>{{ $apiRequest->status }}</dd>
            <dt class="text-base-content/60">Tiempo</dt>
            <dd>{{ $apiRequest->duration_ms }} ms</dd>
            <dt class="text-base-content/60">Ruta</dt>
            <dd class="font-mono">{{ $apiRequest->route ?? 'ninguna (la ruta no existe)' }}</dd>
            @if ($apiRequest->operation)
                <dt class="text-base-content/60">Operación</dt>
                <dd class="font-mono">{{ $apiRequest->operation }}</dd>
            @endif
            <dt class="text-base-content/60">Socio</dt>
            <dd>
                @if ($apiRequest->exchangePartner)
                    <a href="{{ route('admin.system.api.requests', ['socio' => $apiRequest->exchange_partner_id]) }}" class="dui-link">{{ $apiRequest->exchangePartner->name }}</a>
                @else
                    —
                @endif
            </dd>
            <dt class="text-base-content/60">Cuenta</dt>
            <dd>
                @if ($apiRequest->user)
                    <a href="{{ route('admin.system.api.requests', ['usuario' => $apiRequest->user_id]) }}" class="dui-link">{{ $apiRequest->user->name }}</a>
                @else
                    —
                @endif
            </dd>
            <dt class="text-base-content/60">IP</dt>
            <dd class="font-mono">
                @if ($apiRequest->ip)
                    <a href="{{ route('admin.system.api.requests', ['ip' => $apiRequest->ip]) }}" class="dui-link">{{ $apiRequest->ip }}</a>
                @else
                    —
                @endif
            </dd>
            <dt class="text-base-content/60">User-Agent</dt>
            <dd class="break-all font-mono text-xs">{{ $apiRequest->user_agent ?? '—' }}</dd>
        </dl>
    </x-dashboard.panel>

    @foreach (['Parámetros de la URL' => $apiRequest->query, 'Encabezados' => $apiRequest->headers, 'Cuerpo (sin claves ni datos de contacto)' => $apiRequest->body] as $title => $data)
        <x-dashboard.panel :title="$title">
            @if (empty($data))
                <p class="p-4 text-sm text-base-content/60">Nada guardado.</p>
            @else
                <pre class="overflow-x-auto p-4 text-xs">{{ json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
            @endif
        </x-dashboard.panel>
    @endforeach
@endsection
