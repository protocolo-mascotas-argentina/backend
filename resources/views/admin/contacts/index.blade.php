@extends('layouts.dashboard')

@section('title', 'Contactos - Misión Mascota')

@section('heading', 'Contactos')
@section('subheading', 'Las personas detrás de cada publicación, con o sin cuenta en el sitio')

@section('content')
    @include('admin._flash')

    <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <x-dashboard.stat
            label="Contactos"
            :value="number_format($stats['total'], 0, ',', '.')"
            hint="Total registrados"
            icon="user"
            tone="primary" />

        <x-dashboard.stat
            label="Con cuenta"
            :value="number_format($stats['withUser'], 0, ',', '.')"
            hint="Asociados a un usuario"
            icon="users"
            tone="info" />

        <x-dashboard.stat
            label="Con publicaciones"
            :value="number_format($stats['withPosts'], 0, ',', '.')"
            hint="Publicaron al menos una vez"
            icon="paw"
            tone="success" />

        <x-dashboard.stat
            label="Email rebotado"
            :value="number_format($stats['bounced'], 0, ',', '.')"
            hint="No se les puede escribir"
            icon="warning"
            :tone="$stats['bounced'] > 0 ? 'warning' : 'secondary'" />
    </div>

    <div class="dui-card border border-base-300 bg-base-100 shadow-sm">
        <form method="GET" action="{{ route('admin.contacts.index') }}" class="flex flex-col gap-2 p-4 sm:flex-row sm:p-5">
            <input type="hidden" name="sort" value="{{ $sort }}">
            <input type="hidden" name="dir" value="{{ $direction }}">

            <label class="dui-input dui-input-bordered dui-input-sm flex flex-1 items-center gap-2">
                <x-dashboard.icon name="search" class="h-4 w-4 opacity-50" />
                <input type="search"
                       name="search"
                       value="{{ $search ?? '' }}"
                       placeholder="Nombre, apellido, email, teléfono, Instagram o ID"
                       class="grow border-0 bg-transparent focus:outline-none">
            </label>

            <div class="flex flex-wrap items-center gap-2">
                <label class="flex items-center gap-2 text-sm">
                    <input type="checkbox" name="bounced" value="1" @checked($onlyBounced) class="dui-checkbox dui-checkbox-sm">
                    <span>Solo email rebotado</span>
                </label>

                <select name="per_page" class="dui-select dui-select-bordered dui-select-sm bg-base-100 leading-none">
                    @foreach ($perPageOptions as $option)
                        <option value="{{ $option }}" @selected($perPage === $option)>{{ $option }} por página</option>
                    @endforeach
                </select>

                <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm">Filtrar</button>

                @if ($search || $onlyBounced)
                    <a href="{{ route('admin.contacts.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">Limpiar</a>
                @endif
            </div>
        </form>
    </div>

    <div class="dui-card border border-base-300 bg-base-100 shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-base-300 px-4 py-3 sm:px-5">
            <p class="text-sm text-base-content/60">
                {{ number_format($contacts->total(), 0, ',', '.') }} contactos
                @if ($search)
                    para “{{ $search }}”
                @endif
            </p>
            @if ($contacts->hasPages())
                <p class="text-xs text-base-content/40">Página {{ $contacts->currentPage() }} de {{ $contacts->lastPage() }}</p>
            @endif
        </div>

        <div class="overflow-x-auto">
            <table class="dui-table dui-table-sm">
                <thead>
                    <tr>
                        <x-dashboard.table-sort column="id" :sort="$sort" :dir="$direction" class="hidden lg:table-cell">ID</x-dashboard.table-sort>
                        <x-dashboard.table-sort column="nombre" :sort="$sort" :dir="$direction">Nombre</x-dashboard.table-sort>
                        <th class="hidden sm:table-cell">Email</th>
                        <th class="hidden md:table-cell">Teléfono</th>
                        <th class="hidden lg:table-cell">Instagram</th>
                        <th class="hidden lg:table-cell">Usuario</th>
                        <x-dashboard.table-sort column="publicaciones" :sort="$sort" :dir="$direction">Publicaciones</x-dashboard.table-sort>
                        <th class="text-right">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($contacts as $contact)
                        <tr class="hover">
                            <td class="hidden text-xs text-base-content/50 lg:table-cell">{{ $contact->id }}</td>

                            <td>
                                <p class="truncate font-medium">{{ $contact->fullname }}</p>
                                @if ($contact->email_bounced_at)
                                    <span class="dui-badge dui-badge-error dui-badge-sm">⚠️ Email rebotado</span>
                                @endif
                            </td>

                            <td class="hidden text-xs sm:table-cell">{{ $contact->email ?: '—' }}</td>

                            <td class="hidden text-xs md:table-cell">{{ $contact->mobile ?: '—' }}</td>

                            <td class="hidden text-xs lg:table-cell">
                                @if ($contact->instagram)
                                    <a href="{{ $contact->getInstagramUrl() }}" target="_blank" rel="noopener noreferrer"
                                       class="text-primary hover:underline">{{ '@'.$contact->instagram }}</a>
                                @else
                                    <span class="text-base-content/30">—</span>
                                @endif
                            </td>

                            <td class="hidden text-xs lg:table-cell">
                                @if ($contact->user?->username)
                                    <a href="{{ route('user.profile.public', $contact->user->username) }}"
                                       target="_blank" rel="noopener" class="text-primary hover:underline">
                                        {{ $contact->user->username }}
                                    </a>
                                @elseif ($contact->user)
                                    <span class="text-base-content/60">{{ $contact->user->name }}</span>
                                @else
                                    <span class="text-base-content/30">—</span>
                                @endif
                            </td>

                            <td>
                                <div class="flex flex-wrap gap-1">
                                    @if ($contact->lost_pets_count > 0)
                                        <a href="{{ route('admin.contacts.edit', $contact) }}#lost-pets-section"
                                           class="dui-tooltip dui-badge dui-badge-error dui-badge-sm"
                                           data-tip="Publicaciones de perdidos">🚨 {{ $contact->lost_pets_count }}</a>
                                    @endif

                                    @if ($contact->found_pets_count > 0)
                                        <a href="{{ route('admin.contacts.edit', $contact) }}#found-pets-section"
                                           class="dui-tooltip dui-badge dui-badge-success dui-badge-sm"
                                           data-tip="Publicaciones de encontrados">❤️ {{ $contact->found_pets_count }}</a>
                                    @endif

                                    @if ($contact->lost_pets_count === 0 && $contact->found_pets_count === 0)
                                        <span class="text-xs text-base-content/30">Sin publicaciones</span>
                                    @endif
                                </div>
                            </td>

                            <td>
                                <div class="flex items-center justify-end">
                                    <a href="{{ route('admin.contacts.edit', $contact) }}" class="dui-btn dui-btn-ghost dui-btn-xs">
                                        Editar
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <x-dashboard.empty
                                    icon="user"
                                    title="Sin contactos"
                                    description="Ningún contacto coincide con la búsqueda o el filtro aplicado." />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($contacts->hasPages())
        <div>
            {{ $contacts->links() }}
        </div>
    @endif
@endsection
