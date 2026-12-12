@extends('layouts.admin')

@section('title', $creative->name)

@section('content')
<div class="container mx-auto p-6">
    <div class="mx-auto max-w-2xl">
        <h1 class="mb-4 text-2xl font-semibold text-gray-900 dark:text-white">
            {{ $creative->name }} · {{ $sponsor->name }}
        </h1>

        @include('admin._flash')

        <p class="mb-4 text-sm text-gray-600 dark:text-gray-300">
            Al editar el mensaje, el logo o la URL, la pieza vuelve a revisión y deja de mostrarse hasta que se apruebe otra vez.
        </p>

        <form action="{{ route('admin.sponsors.creatives.update', $creative) }}" method="POST" enctype="multipart/form-data"
              class="rounded-lg bg-white p-6 shadow-md dark:bg-gray-800">
            @method('PUT')
            @include('admin.sponsors.creatives._form')
        </form>
    </div>
</div>
@endsection
