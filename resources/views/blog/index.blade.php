@extends('layouts.landing')

@section('title', 'Blog')

@section('content')

@include('landing.header')

<!-- Hero Section -->
<header class="bg-gradient-to-br from-orange-500 via-orange-600 to-orange-700 text-white py-16 relative overflow-hidden">
    <div class="absolute inset-0 bg-black/10"></div>
    <div class="container mx-auto px-4 relative z-10">
        <div class="max-w-3xl mx-auto text-center">
            <div class="inline-flex items-center gap-2 px-4 py-2 bg-white/20 backdrop-blur-sm rounded-full text-sm font-medium mb-6">
                <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                    <path d="M2 5a2 2 0 012-2h12a2 2 0 012 2v10a2 2 0 01-2 2H4a2 2 0 01-2-2V5zm3.293 1.293a1 1 0 011.414 0l3 3a1 1 0 010 1.414l-3 3a1 1 0 01-1.414-1.414L7.586 10 5.293 7.707a1 1 0 010-1.414zM11 12a1 1 0 100 2h3a1 1 0 100-2h-3z"/>
                </svg>
                Noticias y Novedades
            </div>
            <h1 class="text-5xl md:text-6xl font-extrabold mb-6 tracking-tight">
                Blog de Misión Mascota
            </h1>
            <p class="text-xl md:text-2xl text-white/90 leading-relaxed">
                Consejos, historias de éxito y actualizaciones sobre el rescate de mascotas en Argentina
            </p>
        </div>
    </div>
</header>

<!-- Content Section -->
<main class="bg-gray-50 dark:bg-gray-900 min-h-screen py-12">
    <div class="container mx-auto px-4">
        @if($posts->count() > 0)
            <div class="max-w-7xl mx-auto">
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                    @foreach($posts as $post)
                        <article class="group bg-white dark:bg-gray-800 rounded-2xl overflow-hidden shadow-sm hover:shadow-2xl transition-all duration-300 transform hover:-translate-y-1">
                            @if($post->getFeaturedImageUrl())
                                <a href="{{ route('blog.show', $post->slug) }}" class="block relative overflow-hidden aspect-[16/10]">
                                    <img src="{{ $post->getFirstMediaUrl('featured', 'thumb') ?: $post->getFeaturedImageUrl() }}"
                                         alt="{{ $post->title }}"
                                         class="w-full h-full object-cover transform group-hover:scale-105 transition-transform duration-300"
                                         loading="lazy">
                                    <div class="absolute inset-0 bg-gradient-to-t from-black/20 to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
                                </a>
                            @endif

                            <div class="p-6">
                                <div class="flex items-center gap-3 text-xs text-gray-500 dark:text-gray-400 mb-3">
                                    <time datetime="{{ $post->published_at->format('Y-m-d') }}" class="flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                        </svg>
                                        {{ $post->published_at->translatedFormat('d/m/Y') }}
                                    </time>
                                    @if($post->author)
                                        <span>·</span>
                                        <span class="flex items-center gap-1.5">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                            </svg>
                                            {{ $post->author->name }}
                                        </span>
                                    @endif
                                    <span>·</span>
                                    <span class="flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                        {{ ceil(str_word_count(strip_tags($post->content)) / 200) }} min
                                    </span>
                                </div>

                                <h3 class="text-xl font-bold text-gray-900 dark:text-gray-100 mb-3 leading-tight">
                                    <a href="{{ route('blog.show', $post->slug) }}" class="hover:text-orange-600 dark:hover:text-orange-400 transition-colors">
                                        {{ $post->title }}
                                    </a>
                                </h3>

                                <p class="text-gray-600 dark:text-gray-400 mb-4 line-clamp-3 leading-relaxed">
                                    {{ Str::limit(strip_tags($post->content), 150) }}
                                </p>

                                <a href="{{ route('blog.show', $post->slug) }}"
                                   class="inline-flex items-center gap-2 text-orange-600 dark:text-orange-400 hover:text-orange-700 dark:hover:text-orange-300 font-semibold text-sm group-hover:gap-3 transition-all">
                                    Leer artículo completo
                                    <svg class="w-4 h-4 transform group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 8l4 4m0 0l-4 4m4-4H3"/>
                                    </svg>
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>

                <div class="mt-12">
                    {{ $posts->links() }}
                </div>
            </div>
        @else
            <div class="max-w-2xl mx-auto">
                <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-sm p-12 text-center">
                    <svg class="w-16 h-16 mx-auto mb-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 20H5a2 2 0 01-2-2V6a2 2 0 012-2h10a2 2 0 012 2v1m2 13a2 2 0 01-2-2V7m2 13a2 2 0 002-2V9a2 2 0 00-2-2h-2m-4-3H9M7 16h6M7 8h6v4H7V8z"/>
                    </svg>
                    <p class="text-gray-600 dark:text-gray-400 text-lg">
                        No hay artículos publicados aún. ¡Volvé pronto!
                    </p>
                </div>
            </div>
        @endif
    </div>
</main>

@endsection
