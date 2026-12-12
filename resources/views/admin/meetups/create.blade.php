@extends('layouts.admin')

@section('title', 'Nueva charla')

@section('content')
<div class="container mx-auto p-6">
    <div class="mx-auto flex max-w-3xl flex-col gap-4">
        <h1 class="text-2xl font-semibold text-gray-900 dark:text-white">Nueva charla</h1>

        @if ($source)
            <div class="dui-alert dui-alert-info">
                <span>Copiamos los datos de «{{ $source->title }}». Elegí la nueva fecha y revisá el resto antes de guardar.</span>
            </div>
        @endif

        @include('admin._flash')

        <form action="{{ route('admin.meetups.store') }}" method="POST" enctype="multipart/form-data" class="rounded-lg bg-white p-6 shadow-md dark:bg-gray-800">
            @include('admin.meetups._form')
        </form>
    </div>
</div>
@endsection
