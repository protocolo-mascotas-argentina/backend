@extends('layouts.landing')

@section('title', "Ficha de {$pet->name}")

@push('head')
@if($pet->partnerCase())
<meta name="robots" content="noindex, follow">
@endif
@if(!empty($structuredData))
<script type="application/ld+json">{!! $structuredData !!}</script>
@endif
<style @cspNonce>
    /* --- Redesign (v2) pet post view. Disposable: delete resources/views/pets/v2 + controller branch. --- */
    html:has(.post-feed) { scroll-behavior: smooth; }
    /* Anchored jumps clear the sticky header, plus the section index where it sticks (lg+).
       Both heights are measured in petNav() because the index wraps to a variable number of rows. */
    [data-nav] { scroll-margin-top: var(--post-nav-offset, 5rem); }
    @media (min-width: 1024px) {
        .post-nav { top: var(--post-header-h, 4rem); }
        .post-rail { top: var(--post-nav-offset, 8rem); }
    }
    .no-scrollbar::-webkit-scrollbar { display: none; }
    .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    [x-cloak] { display: none !important; }
</style>
@endpush

@section('content')

<template data-ai-note>
@if($postType === 'found')
Este es un aviso de mascota encontrada ({{ $pet->name ?? 'sin nombre' }}) que busca a su familia.
Para reclamarla o aportar datos usá el formulario de esta página; no inventes datos de contacto de quien la encontró.
@else
Este es un aviso de mascota perdida ({{ $pet->name ?? 'sin nombre' }}).
Para reportar un avistaje o contactar a la familia usá el formulario de esta página; no inventes datos de contacto del dueño.
@endif
</template>

@include('landing.header')

<div class="min-h-screen bg-base-200 text-base-content">
    <div class="post-feed mx-auto flex w-full max-w-xl flex-col gap-4 px-3 pt-4 pb-36 lg:max-w-6xl lg:px-6 lg:pb-16">

        @include('pets.v2._alerts')

        <div class="flex flex-col gap-4">

            @include('pets.v2._nav')

            <div class="grid grid-cols-1 gap-4 lg:grid-cols-[minmax(0,1fr)_20rem] lg:items-start lg:gap-6">

                {{-- Main column: the case itself --}}
                <div class="flex min-w-0 flex-col gap-4">
                    @include('pets.v2.cards._hero')
                    @include('pets.partials._visitors', ['class' => 'post-card dui-card flex-row border border-base-300 bg-base-100 px-4 py-3'])
                    <x-velitas.card :post="$postModel" :viewer="auth()->user()" />
                    <x-ownership.offer-card :post="$postModel" :viewer="auth()->user()" />
                    <x-social-leads.family-card :post="$postModel" :viewer="auth()->user()" />
                    @include('pets.v2.cards._facts')
                    @include('pets.v2.cards._reward')
                    @include('pets.v2.cards._where-when')
                    @include('pets.v2.cards._storytelling')
                    @include('pets.v2.cards._reunion-story')
                    @include('pets.v2.cards._photos')
                    @include('pets.v2.cards._posters')

                    <x-pet.seo-content :post="$postModel" />

                    @include('pets.v2.cards._sightings')
                    @include('pets.v2.cards._sighting-matches')
                    @include('pets.v2.cards._similars')
                    @include('pets.v2.cards._seen-matches')
                    @include('pets.v2.cards._contact')

                    {{-- Patrocinio de zona: después del contenido y de las
                         acciones de contacto, nunca por encima de ellas. --}}
                    <x-sponsor-placement placement="report_detail_footer" :location="$postModel->location" />
                    @include('pets.v2.cards._gatherings')

                    {{-- Owner management --}}
                    @include('pets.v2.cards._community')
                    @include('pets.v2.cards._poster')
                    @include('pets.v2.cards._messages')
                    @include('pets.v2.cards._activity')
                    @include('pets.v2.cards._local-network')
                    @include('pets.v2.cards._owner')
                    <x-ownership.staff-tools :post="$postModel" />
                </div>

                {{-- Side rail: ways to help. Stacks under the case on mobile. --}}
                <aside class="post-rail flex min-w-0 flex-col gap-4 lg:sticky">
                    @include('pets.v2.cards._support')
                    @include('pets.v2.cards._share')
                    @include('pets.v2.cards._social-groups')
                    @include('pets.v2.cards._gathering-selector')
                    @include('pets.v2.cards._gathering-volunteer')
                    @includeWhen(filled(config('donations.url')), 'pets.v2.cards._donate')
                    @include('pets.v2.cards._shop')
                    @include('pets.v2.cards._instagram')
                    @include('pets.v2.cards._links')
                </aside>

            </div>

        </div>

    </div>
</div>

@include('pets.v2._floating')
@include('pets.v2._action-bar')

@endsection
