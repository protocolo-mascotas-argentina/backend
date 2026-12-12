@extends('layouts.landing')

@section('title', $ebook->meta_title)

@push('head')
    @if($ebook->published_at)
        <meta property="article:published_time" content="{{ $ebook->published_at->toIso8601String() }}">
    @endif
    <meta property="article:modified_time" content="{{ $ebook->updated_at->toIso8601String() }}">
    <meta property="article:author" content="{{ $ebook->author->name ?? 'Misión Mascota' }}">

    <script type="application/ld+json">
    {
        "@@context": "https://schema.org",
        "@type": "Book",
        "name": "{{ $ebook->title }}",
        "description": "{{ $ebook->meta_description }}",
        "image": "{{ $ebook->getFirstMediaUrl('cover', 'og') ?: $ebook->getCoverImageUrl() }}",
        "author": {
            "@type": "Person",
            "name": "{{ $ebook->author->name ?? 'Misión Mascota' }}"
        },
        "publisher": {
            "@type": "Organization",
            "name": "Misión Mascota"
        },
        "datePublished": "{{ ($ebook->published_at ?? $ebook->created_at)->toIso8601String() }}",
        "dateModified": "{{ $ebook->updated_at->toIso8601String() }}"
    }
    </script>
@endpush

@section('content')

@include('landing.header')

<main class="bg-gray-50 dark:bg-gray-900 min-h-screen py-12">
    <div class="container mx-auto px-4">
        <div class="max-w-5xl mx-auto">
            <!-- Back to Ebooks -->
            <div class="mb-8">
                <a href="{{ route('ebooks.index') }}" class="inline-flex items-center gap-2 text-indigo-600 dark:text-indigo-400 hover:text-indigo-700 dark:hover:text-indigo-300 font-medium transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                    </svg>
                    Volver a ebooks
                </a>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Cover and Info -->
                <div class="lg:col-span-1">
                    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg overflow-hidden sticky top-8">
                        @if($ebook->getCoverImageUrl())
                            <img src="{{ $ebook->getCoverImageUrl() }}"
                                 alt="{{ $ebook->title }}"
                                 class="w-full aspect-[2/3] object-cover">
                        @else
                            <div class="w-full aspect-[2/3] bg-gradient-to-br from-indigo-100 to-purple-100 dark:from-indigo-900 dark:to-purple-900 flex items-center justify-center">
                                <svg class="w-24 h-24 text-indigo-300 dark:text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                                </svg>
                            </div>
                        @endif

                        <div class="p-6">
                            <div class="flex items-center gap-4 text-sm text-gray-500 dark:text-gray-400 mb-4">
                                <span class="flex items-center gap-1">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                    {{ $ebook->estimated_reading_minutes }} min
                                </span>
                                <span class="flex items-center gap-1">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"/>
                                    </svg>
                                    {{ count($ebook->chapters ?? []) }} capítulos
                                </span>
                            </div>

                            @if($progress)
                                <div class="mb-4">
                                    <div class="flex items-center justify-between text-sm mb-1">
                                        <span class="text-gray-600 dark:text-gray-400">Tu progreso</span>
                                        <span class="font-medium text-indigo-600 dark:text-indigo-400">{{ $progress->getProgressPercentage() }}%</span>
                                    </div>
                                    <div class="w-full bg-gray-200 dark:bg-gray-700 rounded-full h-2">
                                        <div class="bg-indigo-600 h-2 rounded-full transition-all" style="width: {{ $progress->getProgressPercentage() }}%"></div>
                                    </div>
                                    @if($progress->getCurrentChapter())
                                        <p class="text-xs text-gray-500 dark:text-gray-400 mt-2">
                                            Último capítulo: {{ $progress->getCurrentChapter()['title'] }}
                                        </p>
                                    @endif
                                </div>
                            @endif

                            <a href="{{ route('ebooks.read', $ebook->slug) }}"
                               class="block w-full text-center px-6 py-3 bg-indigo-600 hover:bg-indigo-700 text-white rounded-lg font-semibold transition-colors shadow-sm hover:shadow-md">
                                @if($progress && $progress->status->value !== 'not_started')
                                    Continuar leyendo
                                @else
                                    Comenzar a leer
                                @endif
                            </a>

                            @if($ebook->author)
                                <div class="mt-4 pt-4 border-t border-gray-200 dark:border-gray-700">
                                    <p class="text-sm text-gray-500 dark:text-gray-400">
                                        Escrito por <span class="font-medium text-gray-900 dark:text-gray-100">{{ $ebook->author->name }}</span>
                                    </p>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Details and TOC -->
                <div class="lg:col-span-2 space-y-8">
                    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg p-8">
                        <h1 class="text-3xl md:text-4xl font-extrabold text-gray-900 dark:text-gray-100 mb-4">
                            {{ $ebook->title }}
                        </h1>

                        @if($ebook->description)
                            <p class="text-lg text-gray-600 dark:text-gray-400 mb-6 leading-relaxed">
                                {{ $ebook->description }}
                            </p>
                        @endif

                        <div class="flex items-center gap-4 text-sm text-gray-500 dark:text-gray-400">
                            @if($ebook->published_at)
                                <time datetime="{{ $ebook->published_at->format('Y-m-d') }}" class="flex items-center gap-1.5">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                    </svg>
                                    Publicado {{ $ebook->published_at->translatedFormat('d \d\e F \d\e Y') }}
                                </time>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800 dark:bg-yellow-900 dark:text-yellow-200">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                    </svg>
                                    Borrador
                                </span>
                            @endif
                        </div>
                    </div>

                    <!-- Table of Contents -->
                    @if(count($ebook->chapters ?? []) > 0)
                        <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg p-8">
                            <h2 class="text-xl font-bold text-gray-900 dark:text-gray-100 mb-6 flex items-center gap-2">
                                <svg class="w-5 h-5 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"/>
                                </svg>
                                Tabla de contenidos
                            </h2>

                            <nav>
                                <ol class="space-y-3">
                                    @foreach($ebook->chapters as $index => $chapter)
                                        <li>
                                            <a href="{{ route('ebooks.read', $ebook->slug) }}#{{ $chapter['id'] }}"
                                               class="flex items-center gap-4 p-3 rounded-lg hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors group">
                                                <span class="flex-shrink-0 w-8 h-8 rounded-full bg-indigo-100 dark:bg-indigo-900 text-indigo-600 dark:text-indigo-400 flex items-center justify-center text-sm font-medium group-hover:bg-indigo-200 dark:group-hover:bg-indigo-800 transition-colors">
                                                    {{ $index + 1 }}
                                                </span>
                                                <span class="text-gray-700 dark:text-gray-300 group-hover:text-gray-900 dark:group-hover:text-gray-100 transition-colors">
                                                    {{ $chapter['title'] }}
                                                </span>
                                                <svg class="w-4 h-4 ml-auto text-gray-400 opacity-0 group-hover:opacity-100 transition-opacity" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                                </svg>
                                            </a>
                                        </li>
                                    @endforeach
                                </ol>
                            </nav>
                        </div>
                    @endif

                    <!-- Share Section -->
                    <div class="bg-white dark:bg-gray-800 rounded-2xl shadow-lg p-8">
                        <div class="flex flex-col sm:flex-row items-center justify-between gap-4">
                            <p class="text-gray-700 dark:text-gray-300 font-medium">
                                Compartir este ebook
                            </p>
                            <div class="flex gap-2">
                                <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(route('ebooks.show', $ebook->slug)) }}"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="p-3 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition-colors">
                                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                                        <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                                    </svg>
                                </a>
                                <a href="https://twitter.com/intent/tweet?url={{ urlencode(route('ebooks.show', $ebook->slug)) }}&text={{ urlencode($ebook->title) }}"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="p-3 bg-sky-500 hover:bg-sky-600 text-white rounded-lg transition-colors">
                                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                                        <path d="M23.953 4.57a10 10 0 01-2.825.775 4.958 4.958 0 002.163-2.723c-.951.555-2.005.959-3.127 1.184a4.92 4.92 0 00-8.384 4.482C7.69 8.095 4.067 6.13 1.64 3.162a4.822 4.822 0 00-.666 2.475c0 1.71.87 3.213 2.188 4.096a4.904 4.904 0 01-2.228-.616v.06a4.923 4.923 0 003.946 4.827 4.996 4.996 0 01-2.212.085 4.936 4.936 0 004.604 3.417 9.867 9.867 0 01-6.102 2.105c-.39 0-.779-.023-1.17-.067a13.995 13.995 0 007.557 2.209c9.053 0 13.998-7.496 13.998-13.985 0-.21 0-.42-.015-.63A9.935 9.935 0 0024 4.59z"/>
                                    </svg>
                                </a>
                                <a href="https://wa.me/?text={{ urlencode($ebook->title . ' ' . route('ebooks.show', $ebook->slug)) }}"
                                   target="_blank"
                                   rel="noopener noreferrer"
                                   class="p-3 bg-green-600 hover:bg-green-700 text-white rounded-lg transition-colors">
                                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                                        <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/>
                                    </svg>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

@endsection
