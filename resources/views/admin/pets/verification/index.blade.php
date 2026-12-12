@extends('layouts.admin')

@section('content')
<div class="bg-white py-6 sm:py-8">
  <div class="mx-auto px-6 lg:px-8">
    <div class="mx-auto text-center mb-16">
      <h2 class="text-3xl font-bold tracking-tight text-gray-900 sm:text-4xl py-10">Verificación de Mascotas</h2>
      <p class="text-md text-gray-600">Mascotas sin colores de pelaje completos: {{ $pets->total() }} registros</p>
    </div>

    @if($pets->count() > 0)
    <!-- Table -->
    <div class="mx-auto max-w-7xl overflow-x-auto">
      <table class="min-w-full divide-y divide-gray-300">
        <thead>
          <tr>
            <th scope="col" class="py-3.5 pl-4 pr-3 text-left text-sm font-semibold text-gray-900">ID</th>
            <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Nombre</th>
            <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Especie</th>
            <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Tipo</th>
            <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Colores</th>
            <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Creado</th>
            <th scope="col" class="relative py-3.5 pl-3 pr-4 sm:pr-0">
              <span class="sr-only">Acciones</span>
            </th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-200">
          @foreach($pets as $pet)
          <tr>
            <td class="whitespace-nowrap py-4 pl-4 pr-3 text-sm font-medium text-gray-900">
              {{ $pet->id }}
            </td>
            <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">
              {{ $pet->name ?? 'S/D' }}
            </td>
            <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">
              {{ $pet->species === 'dog' ? 'Perro' : 'Gato' }}
            </td>
            <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">
              @if($pet->lostPet)
                <span class="inline-flex items-center rounded-md bg-red-50 px-2 py-1 text-xs font-medium text-red-700 ring-1 ring-inset ring-red-600/10">Perdido</span>
              @elseif($pet->foundPet)
                <span class="inline-flex items-center rounded-md bg-green-50 px-2 py-1 text-xs font-medium text-green-700 ring-1 ring-inset ring-green-600/10">Encontrado</span>
              @elseif($pet->seenPet)
                <span class="inline-flex items-center rounded-md bg-blue-50 px-2 py-1 text-xs font-medium text-blue-700 ring-1 ring-inset ring-blue-600/10">Avistado</span>
              @endif
            </td>
            <td class="px-3 py-4 text-sm text-gray-500">
              <div class="flex gap-1">
                @if($pet->coat_color_1)
                  <div class="w-6 h-6 rounded border border-gray-300" style="background-color: {{ $pet->coat_color_1 }}"></div>
                @else
                  <div class="w-6 h-6 rounded border border-gray-300 bg-gray-100 flex items-center justify-center text-xs">?</div>
                @endif
                @if($pet->coat_color_2)
                  <div class="w-6 h-6 rounded border border-gray-300" style="background-color: {{ $pet->coat_color_2 }}"></div>
                @else
                  <div class="w-6 h-6 rounded border border-gray-300 bg-gray-100 flex items-center justify-center text-xs">?</div>
                @endif
                @if($pet->coat_color_3)
                  <div class="w-6 h-6 rounded border border-gray-300" style="background-color: {{ $pet->coat_color_3 }}"></div>
                @else
                  <div class="w-6 h-6 rounded border border-gray-300 bg-gray-100 flex items-center justify-center text-xs">?</div>
                @endif
              </div>
            </td>
            <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">
              {{ $pet->created_at->format('d/m/Y') }}
            </td>
            <td class="relative whitespace-nowrap py-4 pl-3 pr-4 text-right text-sm font-medium sm:pr-0">
              <a href="{{ route('admin.pets.verification.edit', $pet) }}" class="text-indigo-600 hover:text-indigo-900">
                Verificar
              </a>
            </td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>

    <!-- Pagination -->
    <div class="mt-8">
      {{ $pets->links() }}
    </div>
    @else
    <div class="text-center py-12">
      <p class="text-lg text-gray-600">No hay mascotas pendientes de verificación.</p>
    </div>
    @endif

  </div>
</div>
@endsection
