@extends('layouts.dashboard')

@section('title', 'Lista de bloqueo - Misión Mascota')

@section('heading', 'Lista de bloqueo')
@section('subheading', 'Emails y cuentas de Google o Facebook que no pueden volver a registrarse')

@section('content')
    @include('admin._flash')

    <x-dashboard.panel title="Bloquear a mano" subtitle="Para un email o una cuenta que no está registrada. Bloquear a un usuario desde Usuarios ya lo agrega acá.">
        <form method="POST" action="{{ route('admin.banned-identifiers.store') }}" class="grid gap-3 sm:grid-cols-[10rem_1fr]">
            @csrf

            <select name="type" class="dui-select dui-select-bordered dui-select-sm w-full" aria-label="Qué bloquear">
                @foreach ($types as $type)
                    <option value="{{ $type->value }}" @selected(old('type') === $type->value)>{{ $type->label() }}</option>
                @endforeach
            </select>
            <input type="text" name="value" value="{{ old('value') }}" required maxlength="255" placeholder="Email o id de la cuenta"
                   class="dui-input dui-input-bordered dui-input-sm w-full" aria-label="Email o id">
            <textarea name="reason" required maxlength="2000" rows="2" placeholder="Motivo (queda registrado)"
                      class="dui-textarea dui-textarea-bordered w-full sm:col-span-2">{{ old('reason') }}</textarea>
            @if ($errors->any())
                <p class="text-sm text-error sm:col-span-2">{{ $errors->first() }}</p>
            @endif
            <div class="sm:col-span-2">
                <button type="submit" class="dui-btn dui-btn-error dui-btn-sm">Bloquear</button>
            </div>
        </form>
    </x-dashboard.panel>

    <x-dashboard.panel title="Bloqueados" :subtitle="$entries->total().' en la lista'">
        <div class="overflow-x-auto">
            <table class="dui-table dui-table-sm">
                <thead>
                    <tr>
                        <th>Tipo</th>
                        <th>Dato</th>
                        <th>Motivo</th>
                        <th>Origen</th>
                        <th>Fecha</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($entries as $entry)
                        <tr>
                            <td>{{ $entry->type->label() }}</td>
                            <td class="font-mono text-xs">{{ $entry->display }}</td>
                            <td class="max-w-xs">{{ $entry->reason ?: '—' }}</td>
                            <td>
                                @if ($entry->user)
                                    Bloqueo de {{ $entry->user->email }}
                                @elseif ($entry->addedBy)
                                    {{ $entry->addedBy->name }}
                                @else
                                    —
                                @endif
                            </td>
                            <td>{{ $entry->created_at->format('d/m/Y') }}</td>
                            <td>
                                <form method="POST" action="{{ route('admin.banned-identifiers.destroy', $entry) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="dui-btn dui-btn-ghost dui-btn-xs">Quitar</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-base-content/50">La lista está vacía.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-4">{{ $entries->links() }}</div>
    </x-dashboard.panel>
@endsection
