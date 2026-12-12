@extends('layouts.dashboard')

@section('title', 'Planes de difusión')
@section('heading', 'Planes de difusión')
@section('subheading', 'La lista de grupos comunitarios que le pasamos a cada familia, con el seguimiento de lo ya publicado')

@section('content')
    <div class="flex flex-col gap-6">

        <div class="flex flex-wrap items-center justify-end gap-2">
            <a href="{{ route('admin.social-groups.index') }}" class="dui-btn dui-btn-neutral dui-btn-outline dui-btn-sm">
                Directorio de grupos
            </a>
        </div>

        @include('admin.social-groups._flash')

        <form method="POST" action="{{ route('admin.outreach.store') }}"
            class="dui-card flex flex-wrap items-end gap-2 border border-base-300 bg-base-100 p-4">
            @csrf
            <label class="dui-form-control w-40">
                <span class="dui-label-text mb-1">Armar lista para un caso</span>
                <input type="number" min="1" name="mmn" value="{{ old('mmn') }}" placeholder="MMN 12345" required
                    class="dui-input dui-input-bordered dui-input-sm w-full">
            </label>
            <button type="submit" class="dui-btn dui-btn-secondary dui-btn-sm">Armar lista</button>
            <p class="text-xs text-base-content/60">
                Toma los grupos del directorio que cubren la zona y la especie del caso. Si la lista ya existe,
                sólo se agregan los grupos nuevos.
            </p>
        </form>

        <div class="overflow-x-auto">
            <table class="dui-table dui-table-zebra">
                <thead>
                    <tr>
                        <th>Caso</th>
                        <th>Grupos</th>
                        <th>Publicados</th>
                        <th>Email</th>
                        <th>Armada</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($plans as $plan)
                        <tr>
                            <td>
                                <div class="font-medium">{{ $plan->pet?->name ?? 'S/N' }}</div>
                                <div class="text-xs text-base-content/60">MMN {{ $plan->pet_id }}</div>
                            </td>
                            <td>{{ $plan->targets_count }}</td>
                            <td>
                                <span class="dui-badge dui-badge-sm {{ $plan->published_targets_count > 0 ? 'dui-badge-success' : 'dui-badge-ghost' }}">
                                    {{ $plan->published_targets_count }}
                                </span>
                            </td>
                            <td class="text-xs text-base-content/70">
                                @if ($plan->notified_at)
                                    {{ $plan->notified_email }}<br>
                                    {{ $plan->notified_at->format('d/m/Y H:i') }}
                                @else
                                    <span class="text-base-content/50">Sin enviar</span>
                                @endif
                            </td>
                            <td class="text-xs text-base-content/70">
                                {{ $plan->created_at->format('d/m/Y') }}<br>
                                {{ $plan->creator?->name }}
                            </td>
                            <td class="text-right">
                                <a href="{{ route('pet.outreach.show', $plan->pet_id) }}" class="dui-btn dui-btn-neutral dui-btn-outline dui-btn-xs">
                                    Abrir
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-base-content/60">Todavía no hay listas armadas.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>
            {{ $plans->links() }}
        </div>
    </div>
@endsection
