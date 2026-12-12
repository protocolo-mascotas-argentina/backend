@extends('layouts.admin')

@section('title', 'Recorrido del caso')

@section('content')
<div class="bg-white dark:bg-gray-800 py-6 sm:py-8">
    <div class="mx-auto px-6 lg:px-8">
        <div class="mx-auto text-center mb-8">
            <h2 class="text-3xl font-bold tracking-tight text-gray-900 dark:text-white sm:text-4xl py-6">Recorrido del caso</h2>
            <p class="text-md text-gray-600 dark:text-gray-400">
                Los pasos concretos que se le proponen a cada caso, y a los cuántos días del hecho.
                Editar un paso cambia lo que ven los casos abiertos; nunca borra lo que una familia ya marcó.
            </p>
            <div class="mt-4 flex justify-center gap-4">
                <a href="{{ route('admin.journey.create') }}" class="dui-btn dui-btn-secondary dui-btn-xs">Crear paso</a>
            </div>
        </div>

        @if (session('success'))
            <div class="dui-alert dui-alert-success mb-6"><span>{{ session('success') }}</span></div>
        @endif

        @foreach ($personas as $persona)
            <h3 class="text-xl font-bold text-gray-900 dark:text-white mt-8 mb-2">{{ $persona->label() }}</h3>

            <div class="overflow-x-auto">
                <table class="dui-table dui-table-zebra w-full">
                    <thead>
                        <tr>
                            <th>Día</th>
                            <th>Fase</th>
                            <th>Especie</th>
                            <th>Paso</th>
                            <th>Acción</th>
                            <th>Casos</th>
                            <th>Estado</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($steps[$persona->value] ?? [] as $step)
                            <tr>
                                <td class="font-mono">{{ $step->day_offset }}</td>
                                <td><span class="dui-badge dui-badge-sm {{ $step->phase->accent() }}">{{ $step->phase->label() }}</span></td>
                                <td>{{ $step->speciesLabel() }}</td>
                                <td>
                                    <div class="font-bold">{{ $step->title }}</div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400">{{ Str::limit($step->body, 90) }}</div>
                                </td>
                                <td class="font-mono text-xs">{{ $step->action_key ?? '—' }}</td>
                                <td>{{ $step->states_count }}</td>
                                <td>
                                    @if ($step->is_active)
                                        <span class="dui-badge dui-badge-success dui-badge-sm">Activo</span>
                                    @else
                                        <span class="dui-badge dui-badge-ghost dui-badge-sm">Inactivo</span>
                                    @endif
                                </td>
                                <td class="flex gap-2">
                                    <a href="{{ route('admin.journey.edit', $step) }}" class="dui-btn dui-btn-xs">Editar</a>
                                    <form method="POST" action="{{ route('admin.journey.destroy', $step) }}"
                                          data-confirm="¿Dar de baja este paso? Los casos que ya lo tienen conservan su historial.">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="dui-btn dui-btn-xs dui-btn-error">Baja</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" class="text-center text-gray-500">Todavía no hay pasos para este recorrido.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endforeach
    </div>
</div>
@endsection
