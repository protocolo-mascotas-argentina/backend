@extends('layouts.landing')

@section('title', $meetup->title.' - Charlas - Misión Mascota')

@section('content')

@include('landing.header')

<section class="bg-white py-10 dark:bg-gray-900 sm:py-14">
    <div class="mx-auto flex max-w-3xl flex-col gap-6 px-4 sm:px-6">
        @if (session('success'))
            <div class="dui-alert dui-alert-success"><span>{{ session('success') }}</span></div>
        @endif
        @if (session('error'))
            <div class="dui-alert dui-alert-error"><span>{{ session('error') }}</span></div>
        @endif

        @if ($meetup->isDraft())
            <div class="dui-alert dui-alert-warning"><span>Borrador: sólo lo ve el equipo.</span></div>
        @endif

        @include('meetups._cancelled-banner')
        @include('meetups._header')

        <dl class="grid grid-cols-1 gap-4 rounded-2xl border border-gray-200 p-5 text-sm dark:border-gray-700 sm:grid-cols-2">
            @if ($meetup->modality->hasVenue())
                <div class="sm:col-span-2">
                    <dt class="font-semibold text-gray-900 dark:text-white">Dónde</dt>
                    <dd class="text-gray-700 dark:text-gray-300">
                        {{ $meetup->venueLabel() }}
                        @if ($meetup->maps_url)
                            · <a href="{{ $meetup->maps_url }}" target="_blank" rel="noopener" class="font-semibold text-teal-600 hover:underline dark:text-teal-400">Ver en el mapa</a>
                        @endif
                    </dd>
                </div>
            @endif
            @if ($meetup->host_name)
                <div>
                    <dt class="font-semibold text-gray-900 dark:text-white">A cargo de</dt>
                    <dd class="text-gray-700 dark:text-gray-300">{{ $meetup->host_name }}</dd>
                </div>
            @endif
            @if ($meetup->capacity)
                <div>
                    <dt class="font-semibold text-gray-900 dark:text-white">Cupo</dt>
                    <dd class="text-gray-700 dark:text-gray-300">
                        {{ $meetup->capacity }} personas
                        @unless ($meetup->hasEnded())
                            · {{ $meetup->isFull() ? 'completo' : 'quedan '.$meetup->remainingSeats() }}
                        @endunless
                    </dd>
                </div>
            @endif
            @if ($meetup->audiences?->isNotEmpty())
                <div class="sm:col-span-2">
                    <dt class="font-semibold text-gray-900 dark:text-white">Para</dt>
                    <dd class="mt-1 flex flex-wrap gap-1">
                        @foreach ($meetup->audiences as $audience)
                            <span class="dui-badge dui-badge-outline">{{ $audience->label() }}</span>
                        @endforeach
                    </dd>
                </div>
            @endif
        </dl>

        <p class="text-lg text-gray-700 dark:text-gray-300">{{ $meetup->summary }}</p>

        @if ($meetup->description)
            <div class="prose max-w-none dark:prose-invert">{!! $meetup->descriptionHtml() !!}</div>
        @endif

        @include('meetups._rsvp')
    </div>
</section>

@endsection
