@extends('layouts.admin')

@section('title', 'Redes Locales')

@section('content')
    <div class="max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
        <div class="mb-8 flex items-center justify-between">
            <div>
                <h1 class="text-3xl font-bold text-gray-900 dark:text-white">Redes Locales</h1>
                <p class="mt-2 text-gray-600 dark:text-gray-300">
                    Grupos de colaboración vecinal para reunir mascotas con sus familias.
                </p>
            </div>
            <a href="{{ route('admin.local-networks.create') }}"
                class="dui-btn dui-btn-success dui-btn-sm">
                Nueva Red Local
            </a>
        </div>

        @if (session('success'))
            <div class="mb-6 rounded-lg bg-green-100 dark:bg-green-900 px-4 py-3 text-green-800 dark:text-green-100">
                {{ session('success') }}
            </div>
        @endif

        <form method="POST" action="{{ route('admin.local-networks.from-case') }}"
            class="mb-6 flex flex-wrap items-end gap-3 rounded-lg bg-white dark:bg-gray-800 shadow p-4">
            @csrf
            <div class="grow">
                <label for="mmn" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Crear desde un caso</label>
                <input type="text" id="mmn" name="mmn" value="{{ old('mmn') }}" placeholder="MMN 1234"
                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white shadow-sm">
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                    Completamos zona, radio y misiones solas. Si el caso ya está dentro de una red abierta, lo sumamos a esa.
                </p>
                @error('mmn')
                    <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>
            <button type="submit" class="dui-btn dui-btn-success dui-btn-sm">Crear desde caso</button>
        </form>

        <div class="bg-white dark:bg-gray-800 rounded-lg shadow overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                <thead class="bg-gray-50 dark:bg-gray-900">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Nombre</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Zona</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Estado</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Integrantes</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Invitaciones</th>
                        <th class="px-6 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @forelse ($networks as $network)
                        <tr>
                            <td class="px-6 py-4 text-gray-900 dark:text-white font-medium">{{ $network->name }}</td>
                            <td class="px-6 py-4 text-gray-600 dark:text-gray-300">{{ $network->area_label ?? '—' }}</td>
                            <td class="px-6 py-4 text-gray-600 dark:text-gray-300">{{ $network->status->label() }}</td>
                            <td class="px-6 py-4 text-gray-600 dark:text-gray-300">{{ $network->members_count }}</td>
                            <td class="px-6 py-4 text-gray-600 dark:text-gray-300">{{ $network->invites_count }}</td>
                            <td class="px-6 py-4 text-right">
                                <a href="{{ route('admin.local-networks.show', $network) }}"
                                    class="text-green-600 hover:text-green-700 font-medium">Ver</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-6 py-8 text-center text-gray-500 dark:text-gray-400">
                                Todavía no hay Redes Locales.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="mt-6">
            {{ $networks->links() }}
        </div>
    </div>
@endsection
