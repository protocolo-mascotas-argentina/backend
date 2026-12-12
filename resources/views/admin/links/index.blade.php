@extends('layouts.dashboard')

@section('title', 'Enlaces externos')
@section('heading', 'Enlaces externos')
@section('subheading', 'Enlaces a otras publicaciones del caso. Solo los verificados se muestran en la ficha.')

@section('content')
    <div class="flex flex-col gap-6">

        @if (session('links_status'))
            <div class="dui-alert dui-alert-success">
                <span>{{ session('links_status') }}</span>
            </div>
        @endif

        <div class="flex flex-wrap gap-2">
            @foreach ($statuses as $case)
                <a href="{{ route('admin.links.index', ['status' => $case->value]) }}"
                   class="dui-btn dui-btn-sm {{ $status === $case ? 'dui-btn-secondary' : 'dui-btn-neutral dui-btn-outline' }}">
                    {{ $case->label() }}
                    <span class="dui-badge dui-badge-sm">{{ $counts[$case->value] ?? 0 }}</span>
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('admin.links.index') }}"
            class="dui-card grid grid-cols-1 gap-3 border border-base-300 bg-base-100 p-4 sm:grid-cols-3">
            <input type="hidden" name="status" value="{{ $status->value }}">

            <input type="text" name="q" value="{{ $term }}" placeholder="Buscar por url o nombre"
                class="dui-input dui-input-bordered dui-input-sm w-full sm:col-span-1">

            <select name="platform" class="dui-select dui-select-bordered dui-select-sm w-full bg-base-100 leading-none">
                <option value="">Toda plataforma</option>
                @foreach ($platforms as $case)
                    <option value="{{ $case->value }}" @selected($platform === $case)>{{ $case->label() }}</option>
                @endforeach
            </select>

            <button type="submit" class="dui-btn dui-btn-secondary dui-btn-sm">Filtrar</button>
        </form>

        <div class="dui-card border border-base-300 bg-base-100">
            <div class="overflow-x-auto">
                <table class="dui-table dui-table-zebra">
                    <thead>
                        <tr>
                            <th>Destino</th>
                            <th>Caso</th>
                            <th>Origen</th>
                            <th>Clics</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($links as $link)
                            <tr>
                                <td>
                                    <div class="flex flex-col gap-1">
                                        <span class="flex items-center gap-2 font-medium text-base-content">
                                            <x-link.icon :platform="$link->platform" class="h-5 w-5 shrink-0 text-base-content/70" />
                                            {{ $link->destinationHost() }}
                                        </span>
                                        <span class="max-w-md truncate text-xs text-base-content/60">{{ $link->url }}</span>
                                        <div class="flex flex-wrap gap-2">
                                            <span class="dui-badge dui-badge-ghost dui-badge-sm">{{ $link->platformLabel() }}</span>
                                            <span class="dui-badge dui-badge-sm {{ $link->status->badgeClass() }}">{{ $link->status->label() }}</span>
                                        </div>
                                    </div>
                                </td>
                                <td class="text-sm">
                                    @if ($link->linkable?->petable)
                                        <a href="{{ route('pet.profile', $link->linkable->petable) }}#enlaces"
                                           class="text-info hover:underline">
                                            {{ $link->linkable->petable->name ?? 'Ficha' }}
                                            <span class="block text-xs text-base-content/50">MMN {{ $link->linkable->petable->id }}</span>
                                        </a>
                                    @else
                                        <span class="text-base-content/50">—</span>
                                    @endif
                                </td>
                                <td class="text-sm text-base-content/70">
                                    {{ $link->source?->label() ?? '—' }}
                                    @if ($link->creator)
                                        <span class="block text-xs">{{ $link->creator->name }}</span>
                                    @endif
                                    @if ($link->reviewed_at)
                                        <span class="block text-xs text-base-content/50">
                                            revisado {{ $link->reviewed_at->diffForHumans() }}
                                            @if ($link->reviewer) por {{ $link->reviewer->name }} @endif
                                        </span>
                                    @endif
                                </td>
                                <td class="text-sm">{{ $link->clicks }}</td>
                                <td class="text-right">
                                    <div class="flex flex-wrap justify-end gap-2">
                                        <a href="{{ route('links.out', $link) }}" target="_blank" rel="noopener noreferrer"
                                           class="dui-btn dui-btn-neutral dui-btn-outline dui-btn-xs">Ver</a>

                                        @if (! $link->isPublished())
                                            <form method="POST" action="{{ route('admin.links.approve', $link) }}">
                                                @csrf
                                                <button type="submit" class="dui-btn dui-btn-success dui-btn-outline dui-btn-xs">Aprobar</button>
                                            </form>
                                        @endif

                                        @if ($link->status !== \App\Utils\Enums\LinkStatus::UNSAFE)
                                            <form method="POST" action="{{ route('admin.links.reject', $link) }}">
                                                @csrf
                                                <button type="submit" class="dui-btn dui-btn-warning dui-btn-outline dui-btn-xs">Rechazar</button>
                                            </form>
                                        @endif

                                        <form method="POST" action="{{ route('admin.links.destroy', $link) }}"
                                            data-confirm="¿Eliminar este enlace del aviso?">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="dui-btn dui-btn-error dui-btn-outline dui-btn-xs">Eliminar</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-8 text-center text-base-content/60">
                                    No hay enlaces en este estado.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div>
            {{ $links->links() }}
        </div>
    </div>
@endsection
