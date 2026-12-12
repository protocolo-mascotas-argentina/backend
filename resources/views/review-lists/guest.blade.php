@extends('layouts.landing')

@section('title', $reviewList->title.' - Misión Mascota')

@push('head')
    <meta name="robots" content="noindex, nofollow">
@endpush

@section('content')

@include('landing.header')

<div class="bg-base-200 py-8 sm:py-12">
    <div class="mx-auto flex max-w-4xl flex-col gap-6 px-4 sm:px-6 lg:px-8">
        <header class="flex flex-col gap-2 text-center">
            <h1 class="text-3xl font-bold sm:text-4xl">{{ $reviewList->title }}</h1>
            @if ($reviewList->public_note)
                <p class="mx-auto max-w-2xl text-base-content/70">{{ $reviewList->public_note }}</p>
            @endif
            <div>
                <a href="{{ $shareUrl }}" target="_blank" rel="noopener" class="dui-btn dui-btn-success dui-btn-sm">Compartir por WhatsApp</a>
            </div>
        </header>

        @forelse ($cards as $card)
            <section id="par-{{ $card->entry->id }}" class="dui-card bg-base-100 shadow">
                <div class="dui-card-body flex flex-col gap-4">
                    @include('review-lists._pair', ['card' => $card])

                    @include('review-lists._votes', ['entry' => $card->entry, 'tally' => $tallies[$card->entry->id]])

                    @if ($card->isOpen)
                        <div class="flex flex-wrap items-center gap-2">
                            @auth
                                @if (isset($contactUrls[$card->entry->id]))
                                    <a href="{{ $contactUrls[$card->entry->id] }}" target="_blank" rel="noopener" class="dui-btn dui-btn-outline dui-btn-sm">
                                        Tengo información: escribir a Misión Mascota
                                    </a>
                                @endif
                            @else
                                <a href="{{ route('login') }}" class="dui-link text-sm">Iniciá sesión para escribirnos sobre esta coincidencia</a>
                            @endauth
                        </div>
                    @endif
                </div>
            </section>
        @empty
            <div class="dui-alert">Esta lista no tiene coincidencias para mostrar.</div>
        @endforelse

        <p class="text-center text-xs text-base-content/60">
            Disponible hasta el {{ $reviewList->expires_at->format('d/m/Y') }}. Por privacidad, acá no mostramos datos de contacto.
        </p>
    </div>
</div>
@endsection
