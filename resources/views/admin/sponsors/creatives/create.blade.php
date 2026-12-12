@extends('layouts.admin')

@section('title', __('sponsors.admin.creative'))

@section('content')
<div class="container mx-auto p-6">
    <div class="mx-auto max-w-2xl">
        <h1 class="mb-4 text-2xl font-semibold text-gray-900 dark:text-white">
            {{ __('sponsors.admin.creative') }} · {{ $sponsor->name }}
        </h1>

        @include('admin._flash')

        <form action="{{ route('admin.sponsors.creatives.store', $contract) }}" method="POST" enctype="multipart/form-data"
              class="rounded-lg bg-white p-6 shadow-md dark:bg-gray-800">
            @include('admin.sponsors.creatives._form', ['creative' => new App\Models\SponsorCreative])
        </form>
    </div>
</div>
@endsection
