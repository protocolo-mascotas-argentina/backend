@extends('layouts.landing')

@section('title', 'Leyendo: ' . $ebook->title)

@push('head')
    <style @cspNonce>
        /* Prevent horizontal overflow globally */
        html, body {
            overflow-x: hidden;
            max-width: 100vw;
        }

        /* Reading progress bar */
        #reading-progress {
            position: fixed;
            top: 0;
            left: 0;
            width: 0%;
            height: 3px;
            background: linear-gradient(to right, #6366f1, #8b5cf6);
            z-index: 9999;
            transition: width 0.1s ease;
        }

        /* Reader mode styles */
        .reader-content {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Inter', sans-serif;
            font-size: 1rem;
            line-height: 1.75;
            overflow-wrap: break-word;
            word-wrap: break-word;
            word-break: break-word;
            hyphens: auto;
        }

        @media (min-width: 768px) {
            .reader-content {
                font-size: 1.125rem;
                line-height: 1.8;
            }
        }

        /* Prevent long words/URLs from breaking layout */
        .reader-content h1,
        .reader-content h2,
        .reader-content h3,
        .reader-content h4,
        .reader-content p,
        .reader-content li,
        .reader-content blockquote {
            overflow-wrap: break-word;
            word-wrap: break-word;
            word-break: break-word;
            max-width: 100%;
        }

        /* Reading mode toggle */
        .reading-mode-active header:has(nav),
        .reading-mode-active footer,
        .reading-mode-active .reader-header-nav {
            display: none !important;
        }

        .reading-mode-active .reader-content {
            max-width: 700px;
            margin-left: auto;
            margin-right: auto;
        }

        .reading-mode-active {
            background: white !important;
        }

        .reading-mode-active.dark {
            background: #1f2937 !important;
        }

        /* TOC Sidebar */
        .toc-sidebar {
            scrollbar-width: thin;
            scrollbar-color: #e5e7eb transparent;
        }

        .toc-sidebar::-webkit-scrollbar {
            width: 4px;
        }

        .toc-sidebar::-webkit-scrollbar-track {
            background: transparent;
        }

        .toc-sidebar::-webkit-scrollbar-thumb {
            background-color: #e5e7eb;
            border-radius: 2px;
        }

        .dark .toc-sidebar::-webkit-scrollbar-thumb {
            background-color: #374151;
        }

        /* Active chapter indicator */
        .toc-item.active {
            background-color: #eef2ff;
            border-left-color: #6366f1;
        }

        .dark .toc-item.active {
            background-color: rgba(99, 102, 241, 0.1);
        }

        /* Smooth scroll */
        html {
            scroll-behavior: smooth;
        }

        /* Better code blocks */
        .reader-content pre {
            background: #f8fafc !important;
            border: 1px solid #e2e8f0 !important;
            padding: 1rem !important;
            border-radius: 0.5rem !important;
            overflow-x: auto;
            font-size: 0.8rem;
            line-height: 1.5;
            max-width: 100%;
        }

        @media (min-width: 768px) {
            .reader-content pre {
                padding: 1.25rem 1.5rem !important;
                border-radius: 0.75rem !important;
                font-size: 0.9rem;
                line-height: 1.6;
            }
        }

        .reader-content pre code {
            background: transparent !important;
            padding: 0 !important;
            color: #334155 !important;
            font-size: inherit;
            white-space: pre-wrap;
            word-break: break-all;
        }

        .dark .reader-content pre {
            background: #1e293b !important;
            border-color: #334155 !important;
        }

        .dark .reader-content pre code {
            color: #e2e8f0 !important;
        }

        /* Inline code in paragraphs */
        .reader-content :not(pre) > code {
            background: #f1f5f9 !important;
            color: #6366f1 !important;
            padding: 0.125rem 0.375rem !important;
            border-radius: 0.25rem !important;
            font-size: 0.85em !important;
            word-break: break-all;
        }

        .dark .reader-content :not(pre) > code {
            background: #1e293b !important;
            color: #a5b4fc !important;
        }

        /* Mobile-optimized prose spacing */
        @media (max-width: 767px) {
            .reader-content .prose h2 {
                font-size: 1.25rem !important;
                margin-top: 2rem !important;
                margin-bottom: 1rem !important;
                padding-top: 1.5rem !important;
            }

            .reader-content .prose h3 {
                font-size: 1.1rem !important;
                margin-top: 1.5rem !important;
                margin-bottom: 0.75rem !important;
            }

            .reader-content .prose p {
                font-size: 1rem !important;
                line-height: 1.7 !important;
                margin-bottom: 1rem !important;
            }

            .reader-content .prose ul,
            .reader-content .prose ol {
                margin-top: 1rem !important;
                margin-bottom: 1rem !important;
                padding-left: 1.25rem !important;
            }

            .reader-content .prose li {
                font-size: 1rem !important;
                margin-top: 0.25rem !important;
                margin-bottom: 0.25rem !important;
            }

            .reader-content .prose blockquote {
                padding-left: 1rem !important;
                margin-top: 1rem !important;
                margin-bottom: 1rem !important;
                font-size: 0.95rem !important;
            }

            .reader-content .prose img {
                margin-top: 1.5rem !important;
                margin-bottom: 1.5rem !important;
            }
        }
    </style>
@endpush

@section('content')

<!-- Reading Progress Bar -->
<div id="reading-progress"></div>

@include('landing.header')

<div x-data="ebookReader({{ json_encode([
    'ebookId' => $ebook->id,
    'chapters' => $ebook->chapters ?? [],
    'isAuthenticated' => auth()->check(),
    'initialProgress' => $progress ? [
        'chapterId' => $progress->current_chapter_id,
        'scrollPosition' => $progress->scroll_position,
        'readingTimeSeconds' => $progress->reading_time_seconds,
    ] : null,
]) }})"
     @beforeunload.window="saveProgress()">

    <!-- Mobile TOC Drawer -->
    <div x-show="showMobileToc"
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-200"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="fixed inset-0 z-50 lg:hidden"
         @click.self="showMobileToc = false">
        <div class="absolute inset-0 bg-black/50"></div>
        <div x-show="showMobileToc"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="-translate-x-full"
             x-transition:enter-end="translate-x-0"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="translate-x-0"
             x-transition:leave-end="-translate-x-full"
             class="absolute left-0 top-0 bottom-0 w-80 bg-white dark:bg-gray-800 shadow-xl overflow-y-auto">
            <div class="p-4 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between">
                <h3 class="font-bold text-gray-900 dark:text-white">Contenidos</h3>
                <button @click="showMobileToc = false" class="p-2 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>
            <nav class="p-4">
                <ol class="space-y-1">
                    @foreach($ebook->chapters ?? [] as $index => $chapter)
                        <li>
                            <a href="#{{ $chapter['id'] }}"
                               @click="showMobileToc = false; scrollToChapter('{{ $chapter['id'] }}')"
                               class="toc-item flex items-center gap-3 px-3 py-2 rounded-lg border-l-2 border-transparent hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors"
                               :class="{ 'active': activeChapter === '{{ $chapter['id'] }}' }">
                                <span class="flex-shrink-0 w-6 h-6 rounded-full bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-400 flex items-center justify-center text-xs font-medium">
                                    {{ $index + 1 }}
                                </span>
                                <span class="text-sm text-gray-700 dark:text-gray-300">{{ $chapter['title'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ol>
            </nav>
        </div>
    </div>

    <!-- Fixed Controls -->
    <div class="fixed top-4 right-4 z-40 flex items-center gap-2">
        <!-- Mobile TOC Toggle -->
        <button @click="showMobileToc = true"
                class="lg:hidden inline-flex items-center gap-2 px-3 py-2 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 rounded-xl shadow-lg border border-gray-200 dark:border-gray-700 hover:shadow-xl transition-all">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h7"/>
            </svg>
        </button>

        <!-- Reading Mode Toggle -->
        <button @click="toggleReadingMode()"
                class="inline-flex items-center gap-2 px-3 py-2 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-300 rounded-xl shadow-lg border border-gray-200 dark:border-gray-700 hover:shadow-xl transition-all">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>
            </svg>
            <span class="hidden sm:inline text-sm" x-text="readingMode ? 'Salir' : 'Modo lectura'"></span>
        </button>
    </div>

    <main class="bg-gray-50 dark:bg-gray-900 min-h-screen transition-colors overflow-x-hidden">
        <div class="container mx-auto px-3 sm:px-4 py-4 sm:py-8">
            <!-- Header Navigation -->
            <div class="reader-header-nav max-w-5xl mx-auto mb-4 sm:mb-8">
                <a href="{{ route('ebooks.show', $ebook->slug) }}" class="inline-flex items-center gap-2 text-sm sm:text-base text-indigo-600 dark:text-indigo-400 hover:text-indigo-700 dark:hover:text-indigo-300 font-medium transition-colors">
                    <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                    </svg>
                    Volver a detalles
                </a>
            </div>

            <div class="max-w-7xl mx-auto flex gap-4 lg:gap-8">
                <!-- Desktop TOC Sidebar -->
                <aside class="hidden lg:block w-72 flex-shrink-0">
                    <div class="sticky top-8 bg-white dark:bg-gray-800 rounded-2xl shadow-lg overflow-hidden">
                        <div class="p-4 border-b border-gray-200 dark:border-gray-700">
                            <h3 class="font-bold text-gray-900 dark:text-white text-sm">Contenidos</h3>
                            <div class="mt-2 flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                                <span x-text="Math.round(scrollProgress) + '%'"></span>
                                <span>completado</span>
                            </div>
                            <div class="mt-1 w-full bg-gray-200 dark:bg-gray-700 rounded-full h-1">
                                <div class="bg-indigo-600 h-1 rounded-full transition-all" :style="'width: ' + scrollProgress + '%'"></div>
                            </div>
                        </div>
                        <nav class="toc-sidebar p-4 max-h-[calc(100vh-200px)] overflow-y-auto">
                            <ol class="space-y-1">
                                @foreach($ebook->chapters ?? [] as $index => $chapter)
                                    <li>
                                        <a href="#{{ $chapter['id'] }}"
                                           @click.prevent="scrollToChapter('{{ $chapter['id'] }}')"
                                           class="toc-item flex items-center gap-3 px-3 py-2 rounded-lg border-l-2 border-transparent hover:bg-gray-50 dark:hover:bg-gray-700 transition-colors"
                                           :class="{ 'active': activeChapter === '{{ $chapter['id'] }}' }">
                                            <span class="flex-shrink-0 w-6 h-6 rounded-full bg-gray-100 dark:bg-gray-700 text-gray-600 dark:text-gray-400 flex items-center justify-center text-xs font-medium"
                                                  :class="{ 'bg-indigo-100 dark:bg-indigo-900 text-indigo-600 dark:text-indigo-400': activeChapter === '{{ $chapter['id'] }}' }">
                                                {{ $index + 1 }}
                                            </span>
                                            <span class="text-sm text-gray-700 dark:text-gray-300"
                                                  :class="{ 'text-indigo-600 dark:text-indigo-400 font-medium': activeChapter === '{{ $chapter['id'] }}' }">
                                                {{ $chapter['title'] }}
                                            </span>
                                        </a>
                                    </li>
                                @endforeach
                            </ol>
                        </nav>
                    </div>
                </aside>

                <!-- Main Content -->
                <article class="flex-1 min-w-0 overflow-hidden">
                    <div class="reader-content bg-white dark:bg-gray-800 rounded-xl sm:rounded-2xl shadow-lg p-4 sm:p-6 md:p-10 lg:p-14">
                        <!-- Title -->
                        <header class="mb-6 sm:mb-10 text-center border-b border-gray-200 dark:border-gray-700 pb-4 sm:pb-6">
                            <h1 class="text-xl sm:text-2xl md:text-3xl lg:text-4xl font-extrabold text-gray-900 dark:text-gray-100 mb-2 sm:mb-4 break-words">
                                {{ $ebook->title }}
                            </h1>
                            <div class="flex items-center justify-center gap-2 sm:gap-4 text-xs sm:text-sm text-gray-500 dark:text-gray-400">
                                <span>{{ $ebook->estimated_reading_minutes }} min</span>
                                <span>·</span>
                                <span>{{ count($ebook->chapters ?? []) }} capítulos</span>
                            </div>
                        </header>

                        <!-- Content -->
                        <div class="prose prose-sm sm:prose-base md:prose-lg dark:prose-invert max-w-none
                                    prose-headings:font-bold prose-headings:tracking-tight prose-headings:text-gray-900 dark:prose-headings:text-gray-100
                                    prose-h2:text-lg prose-h2:sm:text-xl prose-h2:md:text-2xl prose-h2:mb-3 prose-h2:sm:mb-5 prose-h2:mt-6 prose-h2:sm:mt-10 prose-h2:pt-4 prose-h2:sm:pt-6 prose-h2:border-t prose-h2:border-gray-200 dark:prose-h2:border-gray-700
                                    prose-h3:text-base prose-h3:sm:text-lg prose-h3:md:text-xl prose-h3:mb-2 prose-h3:sm:mb-4 prose-h3:mt-4 prose-h3:sm:mt-6
                                    prose-p:text-gray-800 dark:prose-p:text-gray-200
                                    prose-p:text-base prose-p:md:text-lg prose-p:leading-relaxed prose-p:md:leading-[1.8] prose-p:mb-3 prose-p:sm:mb-4 prose-p:md:mb-5
                                    prose-a:text-indigo-600 dark:prose-a:text-indigo-400
                                    prose-a:font-medium prose-a:no-underline hover:prose-a:underline prose-a:break-all
                                    prose-strong:text-gray-900 dark:prose-strong:text-gray-100
                                    prose-ul:my-3 prose-ul:sm:my-4 prose-ul:md:my-5 prose-ul:text-base prose-ul:md:text-lg prose-ul:pl-4 prose-ul:sm:pl-6
                                    prose-ol:my-3 prose-ol:sm:my-4 prose-ol:md:my-5 prose-ol:text-base prose-ol:md:text-lg prose-ol:pl-4 prose-ol:sm:pl-6
                                    prose-li:my-1 prose-li:sm:my-2 prose-li:text-gray-800 dark:prose-li:text-gray-200
                                    prose-blockquote:border-l-4 prose-blockquote:border-indigo-500
                                    prose-blockquote:pl-3 prose-blockquote:sm:pl-4 prose-blockquote:md:pl-6 prose-blockquote:py-1 prose-blockquote:sm:py-2 prose-blockquote:italic
                                    prose-blockquote:text-gray-700 dark:prose-blockquote:text-gray-300 prose-blockquote:text-sm prose-blockquote:sm:text-base
                                    prose-code:text-indigo-600 dark:prose-code:text-indigo-400
                                    prose-code:bg-gray-100 dark:prose-code:bg-gray-900
                                    prose-code:px-1 prose-code:sm:px-1.5 prose-code:py-0.5 prose-code:rounded prose-code:text-xs prose-code:sm:text-sm
                                    prose-code:before:content-none prose-code:after:content-none
                                    prose-img:rounded-lg prose-img:sm:rounded-xl prose-img:shadow-lg prose-img:my-4 prose-img:sm:my-6 prose-img:md:my-8 prose-img:max-w-full">
                            {!! $ebook->getHtmlContent() !!}
                        </div>

                        <!-- Completion Section -->
                        <div class="mt-8 sm:mt-12 md:mt-16 pt-4 sm:pt-6 md:pt-8 border-t border-gray-200 dark:border-gray-700 text-center">
                            @auth
                                <div x-show="!completed" class="space-y-3 sm:space-y-4">
                                    <p class="text-sm sm:text-base text-gray-600 dark:text-gray-400">¿Terminaste de leer?</p>
                                    <button @click="markAsCompleted()"
                                            class="inline-flex items-center gap-2 px-4 sm:px-6 py-2 sm:py-3 bg-green-600 hover:bg-green-700 text-white rounded-lg text-sm sm:text-base font-semibold transition-colors">
                                        <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                        </svg>
                                        Marcar como completado
                                    </button>
                                </div>
                                <div x-show="completed" class="space-y-3 sm:space-y-4">
                                    <div class="inline-flex items-center gap-2 px-3 sm:px-4 py-1.5 sm:py-2 bg-green-100 dark:bg-green-900 text-green-800 dark:text-green-200 rounded-full text-sm sm:text-base">
                                        <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="currentColor" viewBox="0 0 20 20">
                                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
                                        </svg>
                                        ¡Lectura completada!
                                    </div>
                                </div>
                            @else
                                <p class="text-sm sm:text-base text-gray-600 dark:text-gray-400">
                                    <a href="{{ route('login') }}" class="text-indigo-600 dark:text-indigo-400 hover:underline">Iniciá sesión</a>
                                    para guardar tu progreso de lectura.
                                </p>
                            @endauth

                            <div class="mt-6 sm:mt-8">
                                <a href="{{ route('ebooks.index') }}" class="inline-flex items-center gap-2 text-sm sm:text-base text-indigo-600 dark:text-indigo-400 hover:text-indigo-700 dark:hover:text-indigo-300 font-medium">
                                    <svg class="w-4 h-4 sm:w-5 sm:h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7"/>
                                    </svg>
                                    Ver más ebooks
                                </a>
                            </div>
                        </div>
                    </div>
                </article>
            </div>
        </div>
    </main>
</div>

@push('scripts')
<script @cspNonce>
function ebookReader(config) {
    return {
        ebookId: config.ebookId,
        chapters: config.chapters,
        isAuthenticated: config.isAuthenticated,
        initialProgress: config.initialProgress,

        activeChapter: null,
        scrollProgress: 0,
        readingMode: false,
        showMobileToc: false,
        completed: false,

        // Progress tracking
        lastSaveTime: Date.now(),
        readingStartTime: Date.now(),
        accumulatedReadingTime: config.initialProgress?.readingTimeSeconds || 0,

        init() {
            // Set up intersection observer for chapters
            this.setupChapterObserver();

            // Set up scroll tracking
            this.setupScrollTracking();

            // Auto-save every 30 seconds
            setInterval(() => this.saveProgress(), 30000);

            // Resume position if available
            if (this.initialProgress?.chapterId) {
                setTimeout(() => {
                    this.scrollToChapter(this.initialProgress.chapterId);
                }, 500);
            }

            // Check hash for direct chapter link
            if (window.location.hash) {
                const chapterId = window.location.hash.substring(1);
                setTimeout(() => this.scrollToChapter(chapterId), 100);
            }
        },

        setupChapterObserver() {
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        this.activeChapter = entry.target.id;
                    }
                });
            }, {
                rootMargin: '-20% 0px -70% 0px'
            });

            // Observe all H2 headings
            document.querySelectorAll('.reader-content h2[id]').forEach(heading => {
                observer.observe(heading);
            });
        },

        setupScrollTracking() {
            window.addEventListener('scroll', () => {
                const content = document.querySelector('.reader-content');
                if (!content) return;

                const contentTop = content.offsetTop;
                const contentHeight = content.offsetHeight;
                const windowHeight = window.innerHeight;
                const scrollTop = window.pageYOffset || document.documentElement.scrollTop;

                const start = contentTop - windowHeight / 2;
                const end = contentTop + contentHeight - windowHeight / 2;
                const progress = ((scrollTop - start) / (end - start)) * 100;

                this.scrollProgress = Math.min(Math.max(progress, 0), 100);

                // Update reading progress bar
                document.getElementById('reading-progress').style.width = this.scrollProgress + '%';
            });
        },

        scrollToChapter(chapterId) {
            const element = document.getElementById(chapterId);
            if (element) {
                element.scrollIntoView({ behavior: 'smooth', block: 'start' });
                this.activeChapter = chapterId;
            }
        },

        toggleReadingMode() {
            this.readingMode = !this.readingMode;
            document.body.classList.toggle('reading-mode-active', this.readingMode);

            if (this.readingMode && document.documentElement.classList.contains('dark')) {
                document.body.classList.add('dark');
            } else if (!this.readingMode) {
                document.body.classList.remove('dark');
            }
        },

        async saveProgress() {
            if (!this.isAuthenticated) return;

            const now = Date.now();
            const sessionSeconds = Math.floor((now - this.readingStartTime) / 1000);
            this.readingStartTime = now;

            try {
                await fetch(`/api/ebooks/${this.ebookId}/progress`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({
                        chapter_id: this.activeChapter,
                        scroll_position: Math.round(this.scrollProgress),
                        additional_seconds: sessionSeconds
                    })
                });
            } catch (error) {
                console.error('Failed to save progress:', error);
            }
        },

        async markAsCompleted() {
            if (!this.isAuthenticated) return;

            try {
                await fetch(`/api/ebooks/${this.ebookId}/complete`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    }
                });
                this.completed = true;
            } catch (error) {
                console.error('Failed to mark as completed:', error);
            }
        }
    }
}
</script>
@endpush

@endsection
