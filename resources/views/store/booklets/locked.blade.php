@extends('layouts.landing')

@section('title', $booklet->name)

@push('head')
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/github-markdown-css/5.1.0/github-markdown.min.css" integrity="sha512-KUoB3bZ1XRBYj1QcH4BHCQjurAZnCO3WdrswyLDtp7BMwCw7dPZngSLqILf68SGgvnWHTD5pPaYrXi6wiRJ65g==" crossorigin="anonymous" referrerpolicy="no-referrer">
<style @cspNonce>
    .markdown-body {
        font-size: 1.2rem;
        box-sizing: border-box;
        min-width: 200px;
        max-width: 980px;
        margin: 0 auto;
        padding: 45px;
    }

    @media (max-width: 767px) {
        .markdown-body {
            padding: 10px;
        }
    }

    .markdown-body ul {
        list-style-type: disc;
        margin-left: 1px;
    }

    .markdown-body ol {
        list-style-type: decimal;
        margin-left: 1px;
    }

    .markdown-body li {
        margin-bottom: 6px;
    }
</style>
@endpush

@section('content')

    @include('landing.header')

    <main class="bg-gray-50 px-0 pb-24 sm:px-6 lg:px-8">

        <img src="{{ $booklet->getThumbnailUrl() }}" alt="{{ $booklet->name }}" class="aspect-[16/9] w-full max-w-sm mx-auto bg-gray-100 object-cover sm:aspect-[2/1] lg:aspect-[3/2]">

        <article class="markdown-body">
        Este contenido está disponible sólo para miembros de la comunidad.
        Registrate sin cargo para acceder a este booklet.
        </article>
        <div class="flex items-center justify-between text-center group max-w-md mx-auto">
            <a href="{{ url('/register') }}" class="w-full bg-indigo-500 text-white font-bold py-2 px-4 border-b-4 border-indigo-800 hover:bg-indigo-600 hover:text-indigo-100 hover:border-indigo-900 rounded-lg py-2 px-6 inline-flex items-center mt-8 mb-4 w-auto h-24 dark:border-indigo-600 dark:hover:bg-indigo-700 dark:hover:border-indigo-800">
              <span class="uppercase m-auto text-2xl dark:text-gray-100">Registrarme</span>
            </a>
        </div>

        <div class="w-full mx-auto px-0 sm:px-6">
            <div class="text-gray-500 mt-6  text-center w-full">¿Te sirvió? Ayudanos a ayudar a más familias.</div>
            <x-donate-cta />
        </div>
    </main>

@endsection
