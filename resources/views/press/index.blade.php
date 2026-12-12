@extends('layouts.landing')

@section('title', 'Prensa - Misión Mascota')

@section('content')

@include('landing.header')

<section class="bg-white dark:bg-gray-900 py-12 sm:py-16">
    <div class="mx-auto max-w-7xl px-6 lg:px-8">
        <div class="mx-auto max-w-2xl text-center">
            <p class="text-base font-semibold leading-7 text-orange-600 dark:text-orange-500">Prensa</p>
            <h1 class="mt-2 text-4xl font-bold tracking-tight text-gray-900 dark:text-white sm:text-5xl">Somos comunidad</h1>
            <p class="mt-4 text-lg leading-8 text-gray-600 dark:text-gray-300">Recuperar mascotas lo hacemos entre todos. Estas son las notas que ayudaron a difundirlo.</p>
        </div>

        @if ($articles->isEmpty())
            <p class="mt-12 text-center text-gray-500 dark:text-gray-400">Todavía no hay notas publicadas.</p>
        @else
            <div class="mx-auto mt-12 grid max-w-2xl grid-cols-1 gap-8 lg:mx-0 lg:max-w-none lg:grid-cols-3">
                @foreach ($articles as $article)
                    <article class="group flex flex-col overflow-hidden rounded-2xl border border-gray-200 dark:border-gray-700 bg-white dark:bg-gray-800 shadow-sm hover:shadow-lg transition-shadow">
                        <a href="{{ $article->link() }}" target="_blank" rel="noopener" class="block aspect-[1200/630] overflow-hidden bg-gray-100 dark:bg-gray-700">
                            @if ($article->thumbnailUrl())
                                <img src="{{ $article->thumbnailUrl() }}"
                                     alt="{{ $article->title }}"
                                     loading="lazy"
                                     class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105">
                            @else
                                <div class="flex h-full w-full flex-col items-center justify-center gap-2 bg-gradient-to-br from-orange-100 to-amber-100 dark:from-orange-900/40 dark:to-amber-900/30 transition-transform duration-300 group-hover:scale-105">
                                    <span class="text-5xl" aria-hidden="true">{{ $article->emoji() }}</span>
                                    <span class="px-4 text-center text-lg font-bold text-orange-900 dark:text-orange-100">{{ $article->outlet }}</span>
                                </div>
                            @endif
                        </a>
                        <div class="flex flex-1 flex-col gap-3 p-6">
                            <div class="flex items-center gap-x-3 text-xs">
                                <span class="rounded-full bg-orange-50 dark:bg-orange-900/30 px-3 py-1 font-medium text-orange-700 dark:text-orange-300">{{ $article->outlet }}</span>
                                @if ($article->kindLabel())
                                    <span class="rounded-full bg-gray-100 dark:bg-gray-700 px-3 py-1 font-medium text-gray-700 dark:text-gray-300">{{ $article->emoji() }} {{ $article->kindLabel() }}</span>
                                @endif
                                <time datetime="{{ $article->publishedAt->toDateString() }}" class="text-gray-500 dark:text-gray-400">{{ $article->publishedAt->translatedFormat('j \d\e F \d\e Y') }}</time>
                            </div>
                            <h2 class="text-lg font-semibold leading-6 text-gray-900 dark:text-white">
                                <a href="{{ $article->link() }}" target="_blank" rel="noopener" class="hover:text-orange-600 dark:hover:text-orange-500">{{ $article->title }}</a>
                            </h2>
                            <a href="{{ $article->link() }}" target="_blank" rel="noopener" class="mt-auto inline-flex items-center gap-1 text-sm font-semibold text-orange-600 dark:text-orange-500 hover:underline">
                                {{ $article->actionLabel() }}
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                </svg>
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
</section>

@endsection
