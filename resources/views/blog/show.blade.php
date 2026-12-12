@extends('layouts.landing')

@section('title', $post->meta_title)

@push('head')
    <!-- Additional Article Meta Tags -->
    <meta property="article:published_time" content="{{ $post->published_at->toIso8601String() }}">
    <meta property="article:modified_time" content="{{ $post->updated_at->toIso8601String() }}">
    <meta property="article:author" content="{{ $post->author->name ?? 'Misión Mascota' }}">

    <!-- Schema.org structured data -->
    <script type="application/ld+json">
    {
        "@@context": "https://schema.org",
        "@type": "BlogPosting",
        "headline": "{{ $post->title }}",
        "description": "{{ $post->meta_description }}",
        "image": "{{ $post->getFirstMediaUrl('featured', 'og') ?: $post->getFeaturedImageUrl() }}",
        "author": {
            "@type": "Person",
            "name": "{{ $post->author->name ?? 'Misión Mascota' }}"
        },
        "publisher": {
            "@type": "Organization",
            "name": "Misión Mascota",
            "logo": {
                "@type": "ImageObject",
                "url": "{{ asset('images/logo.png') }}"
            }
        },
        "datePublished": "{{ $post->published_at->toIso8601String() }}",
        "dateModified": "{{ $post->updated_at->toIso8601String() }}"
    }
    </script>

    <style @cspNonce>
        /* Better default font */
        .article-content {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Inter', sans-serif;
            font-size: 1.125rem;
            line-height: 1.75;
        }

        /* Reading progress bar */
        #reading-progress {
            position: fixed;
            top: 0;
            left: 0;
            width: 0%;
            height: 3px;
            background: linear-gradient(to right, #f97316, #ea580c);
            z-index: 9999;
            transition: width 0.1s ease;
        }

        /* Article mode toggle button - always visible */
        .article-mode-toggle {
            position: fixed;
            top: 1rem;
            right: 1rem;
            z-index: 9998;
        }

        /* Article mode transitions */
        .article-mode-active header:has(nav),
        .article-mode-active footer,
        .article-mode-active .back-to-blog-btn,
        .article-mode-active .share-section,
        .article-mode-active .article-header-meta,
        .article-mode-active .featured-image {
            display: none !important;
        }

        .article-mode-active .article-content {
            max-width: 680px;
            margin-left: auto;
            margin-right: auto;
        }

        .article-mode-active .article-header {
            margin-bottom: 3rem;
        }

        .article-mode-active .article-header h1 {
            font-size: 2.5rem;
            margin-bottom: 2rem;
        }

        /* Clean article mode background */
        .article-mode-active {
            background: white !important;
        }

        .article-mode-active.dark {
            background: #1f2937 !important;
        }

        .article-mode-active .article-content {
            background: transparent !important;
            box-shadow: none !important;
            padding: 0 2rem !important;
        }

        /* Better code blocks */
        .article-content pre {
            background: #1e293b !important;
            padding: 1.5rem !important;
            border-radius: 0.75rem !important;
            overflow-x: auto;
        }

        .article-content code {
            font-size: 0.9em;
        }
    </style>
@endpush

@section('content')

<!-- Reading Progress Bar -->
<div id="reading-progress"></div>

@include('landing.header')

<div x-data="articleReader()">
    <!-- Article Mode Toggle - Fixed Position -->
    <button @click="toggleArticleMode()"
            class="article-mode-toggle inline-flex items-center gap-2 px-4 py-2.5 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 rounded-xl shadow-lg hover:shadow-xl transition-all border border-gray-200 dark:border-gray-700">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
        </svg>
        <span class="hidden sm:inline" x-text="articleMode ? 'Salir' : 'Modo lectura'"></span>
    </button>

    <article class="bg-gray-50 dark:bg-gray-900 min-h-screen transition-colors">
    <div class="container mx-auto px-4 py-8">
        <div class="max-w-5xl mx-auto">
            <!-- Back to Blog -->
            <div class="back-to-blog-btn mb-8">
                <a href="{{ route('blog.index') }}" class="inline-flex items-center gap-2 text-orange-600 dark:text-orange-400 hover:text-orange-700 dark:hover:text-orange-300 font-medium transition-colors">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                    </svg>
                    Volver al blog
                </a>
            </div>

            <!-- Article Header -->
            <header class="article-header mb-12 text-center">
                <h1 class="text-4xl md:text-5xl lg:text-6xl font-extrabold text-gray-900 dark:text-gray-100 mb-6 leading-tight tracking-tight">
                    {{ $post->title }}
                </h1>

                <div class="article-header-meta flex items-center justify-center flex-wrap gap-4 text-gray-600 dark:text-gray-400 mb-8">
                    @if($post->author)
                        <div class="flex items-center gap-2">
                            <div class="w-10 h-10 rounded-full bg-gradient-to-br from-orange-400 to-orange-600 flex items-center justify-center text-white font-bold">
                                {{ substr($post->author->name, 0, 1) }}
                            </div>
                            <span class="font-medium text-gray-900 dark:text-gray-100">{{ $post->author->name }}</span>
                        </div>
                        <span class="text-gray-400">·</span>
                    @endif
                    <time datetime="{{ $post->published_at->format('Y-m-d') }}" class="flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                        </svg>
                        {{ $post->published_at->translatedFormat('d \d\e F \d\e Y') }}
                    </time>
                    <span class="text-gray-400">·</span>
                    <span class="flex items-center gap-2">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        {{ ceil(str_word_count(strip_tags($post->content)) / 200) }} min de lectura
                    </span>
                </div>

                <!-- Featured Image -->
                @if($post->getFeaturedImageUrl())
                    <div class="featured-image rounded-2xl overflow-hidden shadow-2xl mb-8">
                        <img src="{{ $post->getFeaturedImageUrl() }}"
                             alt="{{ $post->title }}"
                             class="w-full h-auto">
                    </div>
                @endif
            </header>

            <!-- Article Content -->
            <div class="article-content bg-white dark:bg-gray-800 rounded-2xl shadow-sm p-8 md:p-12 lg:p-16 mb-8">
                <div class="prose prose-lg md:prose-xl dark:prose-invert max-w-none
                            prose-headings:font-bold prose-headings:tracking-tight prose-headings:text-gray-900 dark:prose-headings:text-gray-100
                            prose-h1:text-4xl prose-h1:mb-6 prose-h1:mt-10
                            prose-h2:text-3xl prose-h2:mb-5 prose-h2:mt-10
                            prose-h3:text-2xl prose-h3:mb-4 prose-h3:mt-8
                            prose-h4:text-xl prose-h4:mb-3 prose-h4:mt-6
                            prose-p:text-gray-800 dark:prose-p:text-gray-200
                            prose-p:text-lg prose-p:leading-[1.8] prose-p:mb-8
                            prose-a:text-orange-600 dark:prose-a:text-orange-400
                            prose-a:font-medium prose-a:no-underline hover:prose-a:underline
                            prose-strong:text-gray-900 dark:prose-strong:text-gray-100
                            prose-strong:font-bold
                            prose-em:text-gray-700 dark:prose-em:text-gray-300
                            prose-ul:my-6 prose-ul:text-lg prose-ol:my-6 prose-ol:text-lg
                            prose-li:my-2 prose-li:text-gray-800 dark:prose-li:text-gray-200
                            prose-blockquote:border-l-4 prose-blockquote:border-orange-500
                            prose-blockquote:pl-6 prose-blockquote:py-2 prose-blockquote:italic
                            prose-blockquote:text-gray-700 dark:prose-blockquote:text-gray-300
                            prose-blockquote:text-lg
                            prose-code:text-orange-600 dark:prose-code:text-orange-400
                            prose-code:bg-gray-100 dark:prose-code:bg-gray-900
                            prose-code:px-1.5 prose-code:py-0.5 prose-code:rounded prose-code:text-sm
                            prose-code:before:content-none prose-code:after:content-none
                            prose-pre:bg-gray-900 dark:prose-pre:bg-gray-950
                            prose-pre:text-gray-100 prose-pre:text-sm
                            prose-img:rounded-xl prose-img:shadow-lg prose-img:my-8
                            prose-hr:my-12 prose-hr:border-gray-300 dark:prose-hr:border-gray-700
                            prose-table:text-base
                            prose-th:text-left prose-th:font-bold
                            prose-td:text-gray-700 dark:prose-td:text-gray-300">
                    {!! $post->getHtmlContent() !!}
                </div>
            </div>

            <!-- Share Section -->
            <div class="share-section bg-white dark:bg-gray-800 rounded-2xl shadow-sm p-8 mb-8">
                <div class="flex flex-col md:flex-row items-center justify-between gap-6">
                    <div>
                        <p class="text-lg font-bold text-gray-900 dark:text-gray-100 mb-2">
                            ¿Te gustó este artículo?
                        </p>
                        <p class="text-sm text-gray-600 dark:text-gray-400">
                            Compartilo con otros amantes de las mascotas
                        </p>
                    </div>
                    <div class="flex flex-wrap gap-3">
                        <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(route('blog.show', $post->slug)) }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="inline-flex items-center gap-2 px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-medium transition-colors shadow-sm hover:shadow-md">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/>
                            </svg>
                            Facebook
                        </a>
                        <a href="https://twitter.com/intent/tweet?url={{ urlencode(route('blog.show', $post->slug)) }}&text={{ urlencode($post->title) }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="inline-flex items-center gap-2 px-5 py-2.5 bg-sky-500 hover:bg-sky-600 text-white rounded-lg font-medium transition-colors shadow-sm hover:shadow-md">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M23.953 4.57a10 10 0 01-2.825.775 4.958 4.958 0 002.163-2.723c-.951.555-2.005.959-3.127 1.184a4.92 4.92 0 00-8.384 4.482C7.69 8.095 4.067 6.13 1.64 3.162a4.822 4.822 0 00-.666 2.475c0 1.71.87 3.213 2.188 4.096a4.904 4.904 0 01-2.228-.616v.06a4.923 4.923 0 003.946 4.827 4.996 4.996 0 01-2.212.085 4.936 4.936 0 004.604 3.417 9.867 9.867 0 01-6.102 2.105c-.39 0-.779-.023-1.17-.067a13.995 13.995 0 007.557 2.209c9.053 0 13.998-7.496 13.998-13.985 0-.21 0-.42-.015-.63A9.935 9.935 0 0024 4.59z"/>
                            </svg>
                            Twitter
                        </a>
                        <a href="https://wa.me/?text={{ urlencode($post->title . ' ' . route('blog.show', $post->slug)) }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="inline-flex items-center gap-2 px-5 py-2.5 bg-green-600 hover:bg-green-700 text-white rounded-lg font-medium transition-colors shadow-sm hover:shadow-md">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24">
                                <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/>
                            </svg>
                            WhatsApp
                        </a>
                    </div>
                </div>
            </div>

            <!-- Back to Blog -->
            <div class="share-section text-center">
                <a href="{{ route('blog.index') }}" class="inline-flex items-center gap-2 px-6 py-3 bg-orange-600 hover:bg-orange-700 text-white rounded-lg font-semibold transition-colors shadow-sm hover:shadow-md">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7"/>
                    </svg>
                    Ver más artículos
                </a>
            </div>
        </div>
    </div>
</article>
</div>

@push('scripts')
<script @cspNonce>
function articleReader() {
    return {
        articleMode: false,

        toggleArticleMode() {
            this.articleMode = !this.articleMode;
            const body = document.body;
            const html = document.documentElement;

            body.classList.toggle('article-mode-active', this.articleMode);

            // Preserve dark mode class in article mode
            if (this.articleMode && html.classList.contains('dark')) {
                body.classList.add('dark');
            } else if (!this.articleMode) {
                body.classList.remove('dark');
            }

            if (this.articleMode) {
                // Scroll to article content smoothly
                setTimeout(() => {
                    document.querySelector('.article-content').scrollIntoView({ behavior: 'smooth', block: 'start' });
                }, 100);
            }
        }
    }
}

// Reading progress bar
window.addEventListener('scroll', () => {
    const article = document.querySelector('.article-content');
    if (!article) return;

    const articleTop = article.offsetTop;
    const articleHeight = article.offsetHeight;
    const windowHeight = window.innerHeight;
    const scrollTop = window.pageYOffset || document.documentElement.scrollTop;

    // Calculate progress
    const start = articleTop - windowHeight / 2;
    const end = articleTop + articleHeight - windowHeight / 2;
    const progress = ((scrollTop - start) / (end - start)) * 100;

    // Clamp between 0 and 100
    const clampedProgress = Math.min(Math.max(progress, 0), 100);

    document.getElementById('reading-progress').style.width = clampedProgress + '%';
});
</script>
@endpush

@endsection
