@extends('layouts.landing')

@section('title', __('sponsors.zone_page.title', ['zone' => $zone->name]))

@section('content')

@include('landing.header')

<div class="mx-auto max-w-6xl px-4 py-8">
    <h1 class="text-3xl font-bold text-gray-900 dark:text-white">
        {{ __('sponsors.zone_page.title', ['zone' => $zone->name]) }}
    </h1>
    <p class="mt-2 text-gray-600 dark:text-gray-300">
        {{ __('sponsors.zone_page.subtitle', ['zone' => $zone->fullName()]) }}
    </p>

    @forelse($groups as $group)
        <section class="mt-8">
            <h2 class="mb-3 text-xl font-semibold text-gray-900 dark:text-white">{{ $group['label'] }}</h2>

            <div class="grid grid-cols-2 gap-1 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6">
                @foreach($group['posts'] as $post)
                    <x-pet-wall-tile :post="$post" />
                @endforeach
            </div>
        </section>

        {{-- Una sola tarjeta por vista: después del primer grupo de publicaciones. --}}
        @if($loop->first)
            <x-sponsor-placement placement="zone_page_inline" :zone="$zone" />
        @endif
    @empty
        <p class="mt-8 rounded border border-dashed border-gray-300 p-6 text-center text-gray-600 dark:border-gray-600 dark:text-gray-300">
            {{ __('sponsors.zone_page.empty') }}
        </p>
    @endforelse
</div>

@endsection
