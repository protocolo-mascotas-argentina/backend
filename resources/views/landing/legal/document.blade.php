@extends('layouts.landing')

@section('title', $title.' - Misión Mascota')

@push('head')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/github-markdown-css/5.1.0/github-markdown.min.css" integrity="sha512-KUoB3bZ1XRBYj1QcH4BHCQjurAZnCO3WdrswyLDtp7BMwCw7dPZngSLqILf68SGgvnWHTD5pPaYrXi6wiRJ65g==" crossorigin="anonymous" referrerpolicy="no-referrer">
<style @cspNonce>
    .markdown-body {
        box-sizing: border-box;
        min-width: 200px;
        max-width: 980px;
        margin: 0 auto;
        padding: 45px;
    }

    @media (max-width: 767px) {
        .markdown-body {
            padding: 15px;
        }
    }
</style>
@endpush

@section('content')

    @include('landing.header')

    @if ($version)
        <div class="mx-auto max-w-[980px] px-4 pt-8">
            <div class="rounded-2xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                Estás viendo la versión publicada el
                {{ \Illuminate\Support\Carbon::parse($version)->format('d/m/Y') }}.
                <a href="{{ route($liveRoute) }}" class="underline">Ver la versión vigente</a>.
            </div>
        </div>
    @endif

    @isset($animalLaw)
        <div class="mx-auto max-w-[980px] px-4 pt-8">
            @include('legal.partials.animal-law')
        </div>
    @endisset

    <article class="markdown-body">
    @markdown($document)
    </article>

    <div class="mx-auto max-w-[980px] px-4 pb-12 text-center text-sm text-gray-500">
        <a href="{{ route($versionsRoute) }}" class="underline">Versiones anteriores</a>
    </div>

@endsection
