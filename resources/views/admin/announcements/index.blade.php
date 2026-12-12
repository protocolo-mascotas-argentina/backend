@extends('layouts.admin')

@section('content')
<main class="max-w-7xl mx-auto sm:px-6 lg:px-8 px-4">

  @if (isset($errors) && $errors->any())
      <div class="relative px-3 py-3 mb-4 border rounded bg-red-200 border-red-300 text-red-800">
          @foreach ($errors->all() as $error)
              {{ $error }} <br>
          @endforeach
      </div>
  @endif

  <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
    @if($announcement->exists ?? false)
    <form id="post-announcement" action="{{ route('system.announcements.update', $announcement) }}" method="POST">
    @else
    <form id="post-announcement" action="{{ route('system.announcements.store') }}" method="POST">
    @endif
    {!! csrf_field() !!}

    <div>
      <label for="type" class="block text-md font-bold text-gray-700 py-3">Tipo</label>
      <div class="mt-1">
        <div>
          <select id="type" name="type" class="mt-1 block w-full pl-3 pr-10 py-2 text-base border-gray-300 focus:outline-none focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm rounded-md">
            @foreach($typesSelect as $typeName)
            <option value="{{ $typeName }}" @if( old('type', $announcement->type) === $typeName) selected @endif>{{ $typeName }}</option>
            @endforeach
          </select>
        </div>

      </div>
    </div>

    <div>
      <label for="message" class="block text-md font-bold text-gray-700 py-3">Mensaje</label>
      <div class="mt-1">
        <input type="text" name="message" id="message" class="border border-gray-300 rounded px-4 text-xl focus:ring-indigo-500 focus:border-indigo-500 block w-full border-gray-300 rounded-md py-3" placeholder="" aria-describedby="Message" value="{{ old('message', $announcement->message) }}">
      </div>
    </div>

    <div>
      <label for="duration" class="block text-md font-bold text-gray-700 py-3">Duración</label>
      <div class="mt-1">
        <input type="text" name="duration" id="duration" class="border border-gray-300 rounded px-4 text-xl focus:ring-indigo-500 focus:border-indigo-500 block w-full font-mono border-gray-300 rounded-md py-3" placeholder="" aria-describedby="duration" value="{{ old('duration', 60) }}">
      </div>
      <p class="mt-2 text-sm text-gray-500" id="disabled-hubshops-hint">En minutos.</p>
    </div>

    <button type="submit" class="dui-btn dui-btn-secondary dui-btn-sm mt-6">
      Publicar Anuncio
      <svg class="ml-3 -mr-1 h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4" />
      </svg>
    </button>

    </form>
  </div>
</main>
@endsection
