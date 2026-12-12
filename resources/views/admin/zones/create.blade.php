@extends('layouts.admin')

@section('title', __('sponsors.admin.zone'))

@section('content')
<div class="container mx-auto p-6">
    <div class="mx-auto max-w-2xl">
        <h1 class="mb-4 text-2xl font-semibold text-gray-900 dark:text-white">{{ __('sponsors.admin.zone') }}</h1>

        @include('admin._flash')

        <form action="{{ route('admin.zones.store') }}" method="POST" class="rounded-lg bg-white p-6 shadow-md dark:bg-gray-800">
            @include('admin.zones._form')
        </form>
    </div>
</div>
@endsection
