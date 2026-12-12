@extends('layouts.admin')

@section('title', __('sponsors.admin.create'))

@section('content')
<div class="container mx-auto p-6">
    <div class="mx-auto max-w-3xl">
        <h1 class="mb-4 text-2xl font-semibold text-gray-900 dark:text-white">{{ __('sponsors.admin.create') }}</h1>

        <form action="{{ route('admin.sponsors.store') }}" method="POST" class="rounded-lg bg-white p-6 shadow-md dark:bg-gray-800">
            @include('admin.sponsors._form')
        </form>
    </div>
</div>
@endsection
