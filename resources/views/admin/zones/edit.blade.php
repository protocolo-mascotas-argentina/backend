@extends('layouts.admin')

@section('title', $zone->name)

@section('content')
<div class="container mx-auto p-6">
    <div class="mx-auto max-w-2xl">
        <h1 class="mb-4 text-2xl font-semibold text-gray-900 dark:text-white">{{ $zone->name }}</h1>

        @include('admin._flash')

        <form action="{{ route('admin.zones.update', $zone) }}" method="POST" class="rounded-lg bg-white p-6 shadow-md dark:bg-gray-800">
            @method('PUT')
            @include('admin.zones._form')
        </form>
    </div>
</div>
@endsection
