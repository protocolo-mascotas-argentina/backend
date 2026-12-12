@extends('layouts.dashboard')

@section('title', 'Avisos generales - Misión Mascota')

@section('heading', 'Avisos generales')
@section('subheading', 'Mensajes que aparecen en la campanita de todas las cuentas')

@section('content')
    @include('admin._flash')

    <div>
        <a href="{{ route('admin.dashboard') }}" class="dui-btn dui-btn-ghost dui-btn-sm">← Volver al panel</a>
    </div>

    <x-dashboard.panel title="Publicar un aviso"
                       subtitle="Se guarda una sola vez y lo ve toda la comunidad; cada usuario lo marca leído por su cuenta">
        <form action="{{ route('admin.general-notifications.store') }}" method="POST" class="flex flex-col gap-4">
            @csrf

            <x-dashboard.input name="title" label="Título" required hint="Máximo 150 caracteres" />

            <x-dashboard.textarea name="body" label="Texto" rows="3" hint="Opcional. Máximo 1000 caracteres" />

            <x-dashboard.input name="url" label="Enlace" type="url" hint="Opcional. A dónde lleva el aviso al tocarlo" />

            <div class="grid gap-4 sm:grid-cols-2">
                <x-dashboard.input name="published_at" label="Publicar desde" type="datetime-local"
                                   hint="Vacío = ahora mismo" />
                <x-dashboard.input name="expires_at" label="Dejar de mostrar" type="datetime-local"
                                   hint="Vacío = sin vencimiento" />
            </div>

            <div class="border-t border-base-300 pt-4">
                <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm">Publicar aviso</button>
            </div>
        </form>
    </x-dashboard.panel>

    <x-dashboard.panel title="Avisos publicados">
        <div class="overflow-x-auto">
            <table class="dui-table dui-table-sm">
                <thead>
                    <tr>
                        <th>Título</th>
                        <th>Desde</th>
                        <th>Hasta</th>
                        <th>Autor</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($notifications as $notification)
                        <tr>
                            <td>
                                <span class="font-medium">{{ $notification->title }}</span>
                                @if ($notification->trashed())
                                    <span class="dui-badge dui-badge-ghost dui-badge-sm">dado de baja</span>
                                @endif
                                @if ($notification->body)
                                    <span class="block text-xs text-base-content/60">{{ Str::limit($notification->body, 90) }}</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-xs">{{ $notification->published_at?->format('d/m/Y H:i') }}</td>
                            <td class="whitespace-nowrap text-xs">{{ $notification->expires_at?->format('d/m/Y H:i') ?? '—' }}</td>
                            <td class="whitespace-nowrap text-xs">{{ $notification->author?->name ?? '—' }}</td>
                            <td class="text-right">
                                @unless ($notification->trashed())
                                    <form action="{{ route('admin.general-notifications.destroy', $notification) }}" method="POST">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="dui-btn dui-btn-ghost dui-btn-xs text-error">Dar de baja</button>
                                    </form>
                                @endunless
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-sm text-base-content/60">Todavía no publicaste avisos generales.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $notifications->links() }}
    </x-dashboard.panel>
@endsection
