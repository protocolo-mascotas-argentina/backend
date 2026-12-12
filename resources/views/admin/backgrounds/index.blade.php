@extends('layouts.admin')

@push('styles')
  <!-- Add any additional styles if needed -->
@endpush

@push('scripts')
<script @cspNonce type="text/javascript">
document.addEventListener('DOMContentLoaded', function () {
    var backgroundOptions = {
        valueNames: [
            'name', 'filename', 'collection', 'species', 'keyword', 'enabled'
        ]
    };
    var backgroundList = new window.List('backgrounds-table', backgroundOptions);

    backgroundList.sort('name', { order: "asc" });
});
</script>
@endpush

@section('content')
<div class="bg-white py-6 sm:py-8">
  <div class="mx-auto px-6 lg:px-8">
    <div class="mx-auto text-center mb-16">
      <h2 class="text-3xl font-bold tracking-tight text-gray-900 sm:text-4xl py-10">Fondos</h2>
      <div class="text-md text-gray-600">{{ $backgroundsCount ?? '' }} registros</div>
    </div>

    <!-- Table -->
    <div id="backgrounds-table" class="mx-auto max-w-2xl lg:max-w-none overflow-x-auto">
      <input class="search bg-gray-50 border-2 rounded border-gray-300 px-4 py-2 mb-4 font-bold text-xl" placeholder="Buscar en la tabla" />
      <table class="min-w-full divide-y divide-gray-200">
        <thead class="bg-gray-50">
          <tr>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider sort" data-sort="image">Imagen</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider sort" data-sort="name">Nombre</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider sort" data-sort="filename">Archivo</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider sort" data-sort="collection">Colección</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider sort" data-sort="species">Especie</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider sort" data-sort="keyword">Palabra</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider sort" data-sort="enabled">Activo</th>
          </tr>
        </thead>
        <tbody class="list bg-white divide-y divide-gray-200">
          @foreach($backgrounds as $background)
          <tr>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 name">
              <img alt="Fondo" src="{{ $background->getThumbnailURL() }}" alt="" class="w-12 h-12 rounded">
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 name">
              <a href="{{ route('admin.backgrounds.edit', $background) }}" class="underline">{{ $background->name ?? 'N/D' }}</a>
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 filename">{{ $background->filename }}</td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 collection">{{ $background->collection }}</td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 species">
              @if($background->species)
                <x-species-label :species="$background->species" size="4" />
              @endif
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 keyword">{{ $background->keyword }}</td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 enabled">
              @if($background->enabled)
                <span class="relative z-10 rounded-full font-bold bg-green-50 px-3 py-1.5 text-green-600 hover:bg-gray-100">Sí</span>
              @else
                <span class="relative z-10 rounded-full font-bold bg-red-50 px-3 py-1.5 text-red-600 hover:bg-gray-100">No</span>
              @endif
            </td>
          </tr>
          @endforeach
        </tbody>
      </table>
    </div>


  </div>
</div>

@endsection
