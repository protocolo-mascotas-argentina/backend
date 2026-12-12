@extends('layouts.admin')

@section('title', $partner->name.' · Intercambio')

@section('content')
    <div class="container mx-auto p-6">
        <div class="mb-6">
            <a href="{{ route('admin.exchange-partners.index') }}" class="text-sm underline">Plataformas de intercambio</a>
            <h1 class="text-2xl font-semibold text-gray-900 dark:text-gray-100">{{ $partner->name }} <span class="font-mono text-base font-normal text-gray-500 dark:text-gray-400">{{ $partner->publisher }}</span></h1>
            <p class="text-sm text-gray-500 dark:text-gray-400">Cada llamada que hizo, con lo que pidió y qué le respondimos.</p>
        </div>

        <div class="mb-6">
            @include('admin._flash')
        </div>

        <form method="POST" action="{{ route('admin.exchange-inbound.partner', $partner) }}" class="mb-6 flex flex-col gap-4 rounded-lg bg-white p-4 shadow dark:bg-gray-800" data-partner-inbound>
            @csrf
            <div>
                <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Casos que nos publica</h2>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    @if ($partner->canPush())
                        Tiene cases:write.
                        {{ $partner->write_terms_accepted_at ? 'Aceptó las condiciones de publicación el '.$partner->write_terms_accepted_at->format('d/m/Y').'.' : 'Todavía no aceptó las condiciones de publicación: sus envíos se rechazan.' }}
                    @else
                        No tiene cases:write. Para dárselo, pausala y reactivala marcando el permiso.
                    @endif
                </p>
                @if ($inboundCounts->isNotEmpty())
                    <p class="mt-1 text-sm text-gray-700 dark:text-gray-300">
                        @foreach ($inboundCounts as $status => $total)
                            <span class="mr-3">{{ $status }}: <strong>{{ $total }}</strong></span>
                        @endforeach
                    </p>
                @endif
            </div>

            <input type="hidden" name="auto_publish" value="0">
            <label class="flex items-start gap-2 text-sm text-gray-800 dark:text-gray-200">
                <input type="checkbox" name="auto_publish" value="1" class="mt-1" @checked($partner->auto_publish)>
                <span>Publicar sus casos al llegar. Si no, cada caso espera aprobación en «Recibidos». Un posible duplicado espera siempre.</span>
            </label>

            <div class="grid gap-4 md:grid-cols-2">
                <label class="flex flex-col gap-1 text-sm text-gray-800 dark:text-gray-200">
                    Dirección de su protocolo, para avisarle coincidencias
                    <input type="url" name="outbound_base_url" value="{{ old('outbound_base_url', $partner->outbound_base_url) }}" placeholder="https://{{ $partner->publisher }}/meidam/v1" class="dui-input dui-input-bordered dui-input-sm">
                </label>
                <label class="flex flex-col gap-1 text-sm text-gray-800 dark:text-gray-200">
                    Clave que nos emitió {{ $partner->outbound_key ? '(cargada; vacío la mantiene)' : '' }}
                    <input type="password" name="outbound_key" autocomplete="off" class="dui-input dui-input-bordered dui-input-sm">
                </label>
            </div>
            @if ($partner->outbound_key)
                <label class="flex items-center gap-2 text-sm text-gray-800 dark:text-gray-200">
                    <input type="checkbox" name="forget_outbound_key" value="1"> Borrar la clave cargada
                </label>
            @endif

            <button type="submit" class="dui-btn dui-btn-sm dui-btn-primary self-start">Guardar</button>
        </form>

        @can('system')
            <div>
                <a href="{{ route('admin.system.api.requests', ['socio' => $partner->id]) }}" class="dui-btn dui-btn-sm dui-btn-outline">Todos sus pedidos, también los rechazados y los que fallaron</a>
            </div>
        @endcan

        <div class="overflow-x-auto rounded-lg bg-white shadow dark:bg-gray-800">
            @if ($calls->isEmpty())
                <p class="p-6 text-sm text-gray-500 dark:text-gray-400">Todavía no hizo llamadas.</p>
            @else
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 text-left text-gray-500 dark:border-gray-700 dark:text-gray-400">
                            <th class="px-4 py-2 text-xs font-medium uppercase">Cuándo</th>
                            <th class="px-4 py-2 text-xs font-medium uppercase">Llamada</th>
                            <th class="px-4 py-2 text-xs font-medium uppercase">Estado</th>
                            <th class="px-4 py-2 text-xs font-medium uppercase">Parámetros</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @foreach ($calls as $call)
                            <tr class="align-top text-gray-800 dark:text-gray-200">
                                <td class="whitespace-nowrap px-4 py-3">{{ $call->created_at->format('d/m/Y H:i:s') }}</td>
                                <td class="px-4 py-3 font-mono text-xs">{{ $call->description }}</td>
                                <td class="px-4 py-3 font-mono">{{ $call->properties['status'] ?? '' }}</td>
                                <td class="px-4 py-3 font-mono text-xs">@json($call->properties['query'] ?? [])</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                <div class="p-4">{{ $calls->links() }}</div>
            @endif
        </div>
    </div>
@endsection
