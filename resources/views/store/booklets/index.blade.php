@extends('layouts.landing')

@push('styles')
@endpush

@section('content')

@include('landing.header')
<div class="bg-white py-24 sm:py-32">
  <div class="mx-auto max-w-7xl px-6 lg:px-8">
    <div class="mx-auto max-w-2xl text-center">
      <h2 class="text-3xl font-bold tracking-tight text-gray-900 sm:text-4xl">Guías Rápidas</h2>
      <p class="mt-2 text-lg leading-8 text-gray-600">Este catálogo de guías rápidas de bolsillo está diseñado para que las tengas siempre a mano. Con un precio accesible, tu compra nos ayuda a mejorar continuamente nuestra plataforma de búsqueda y rescate de mascotas perdidas, manteniendo nuestro servicio de avisos siempre gratuito como prioridad.</p>
    </div>
    <div class="mx-auto mt-16 grid max-w-2xl grid-cols-1 gap-x-8 gap-y-20 lg:mx-0 lg:max-w-none lg:grid-cols-3">
      @foreach($booklets as $booklet)
      <article class="flex flex-col items-start justify-between hover:bg-gray-50 bg-gray-100 p-4 rounded-xl">
        <div class="relative w-full">
          <img src="{{ $booklet->getThumbnailUrl() }}" alt="" class="aspect-[16/9] w-full rounded-2xl bg-gray-100 object-cover sm:aspect-[2/1] lg:aspect-[3/2]">
          <div class="absolute inset-0 rounded-2xl ring-1 ring-inset ring-gray-900/10"></div>
        </div>
        <div class="max-w-xl">
          <div class="mt-8 flex items-center gap-x-4 text-xs">
            <time datetime="{{ $booklet->edition->format('Y-m-d') }}" class="text-gray-500">{{ $booklet->edition->format('d/m/Y') }}</time>
            <span class="relative z-10 rounded-full bg-gray-50 px-3 py-1.5 font-medium text-gray-600">{{ $booklet->category }}</span>
            @if($booklet->price == 0.0)
            <span class="relative z-10 rounded-full bg-gray-50 px-3 py-1.5 font-medium text-green-200 bg-green-800">A VOLUNTAD</span>
            @else
            <span class="relative z-10 rounded-full bg-gray-50 px-3 py-1.5 font-medium text-green-700 bg-green-50">@money($booklet->price)</span>
            @endif
            <span class="relative z-10 rounded-full bg-gray-50 px-3 py-1.5 font-medium text-gray-700 bg-gray-50">
              <svg class="inline h-4 w-4 mr-2" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>{{ $booklet->getHitsCount() }}</span>
          </div>
          <div class="group relative">
            <h3 class="mt-3 text-lg font-semibold leading-6 text-gray-900">
                <span class="absolute inset-0"></span>
                {{ $booklet->name }}
            </h3>
            <p class="mt-5 line-clamp-5 text-sm leading-6 text-gray-600">{{ $booklet->excerpt }}</p>
          </div>
          <div class="relative mt-8 flex items-center gap-x-4">
            <img src="{{ asset('/storage/site/thumb-300x300.jpg') }}" alt="" class="h-10 w-10 rounded-full bg-gray-100">
            <div class="text-sm leading-6">
              <p class="font-semibold text-gray-900">
                  <span class="absolute inset-0"></span>
                  por Misión Mascota
              </p>
              <p class="text-gray-600">Autor Original</p>
            </div>
          </div>
        </div>
        <div class="w-full">
            @if($booklet->isFree())
            <a href="{{ route('booklet.read', $booklet) }}" class="w-full bg-indigo-500 text-white font-bold py-2 px-4 border-b-4 border-indigo-800 hover:bg-indigo-600 hover:text-indigo-100 hover:border-indigo-900 rounded-lg py-2 px-6 inline-flex items-center mt-8 mb-4 w-auto h-24 dark:border-indigo-600 dark:hover:bg-indigo-700 dark:hover:border-indigo-800">
              <span class="uppercase m-auto text-2xl dark:text-gray-100">Leer Guía</span>
                <svg width="32" height="32" class="group-hover:text-white dark:group-hover:text-gray-200" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 7.5h1.5m-1.5 3h1.5m-7.5 3h7.5m-7.5 3h7.5m3-9h3.375c.621 0 1.125.504 1.125 1.125V18a2.25 2.25 0 0 1-2.25 2.25M16.5 7.5V18a2.25 2.25 0 0 0 2.25 2.25M16.5 7.5V4.875c0-.621-.504-1.125-1.125-1.125H4.125C3.504 3.75 3 4.254 3 4.875V18a2.25 2.25 0 0 0 2.25 2.25h13.5M6 7.5h3v3H6v-3Z"/></svg>
            </a>
            @endif
        </div>
      </article>
      @endforeach

      <!-- More posts... -->
    </div>
  </div>
</div>
@endsection
