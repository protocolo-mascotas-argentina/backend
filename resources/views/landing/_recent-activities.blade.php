<section class="relative bg-gradient-to-br from-blue-50 via-indigo-50 to-purple-50 dark:from-gray-900 dark:via-indigo-900/20 dark:to-purple-900/20 py-16 rounded-3xl overflow-hidden shadow-xl border-2 border-blue-200 dark:border-blue-800 transition-colors duration-300">
    <!-- Decorative background elements -->
    <div class="absolute inset-0 overflow-hidden pointer-events-none">
        <div class="absolute top-10 right-10 w-40 h-40 bg-blue-300/20 dark:bg-blue-700/20 rounded-full blur-3xl"></div>
        <div class="absolute bottom-10 left-10 w-48 h-48 bg-purple-300/20 dark:bg-purple-700/20 rounded-full blur-3xl"></div>
    </div>

    <div class="relative max-w-7xl mx-auto px-6 sm:px-8">
        <!-- Header -->
        <div class="text-center mb-10">
            <div class="inline-flex items-center gap-2 px-4 py-2 bg-gradient-to-r from-blue-500 to-purple-500 dark:from-blue-600 dark:to-purple-600 text-white rounded-full shadow-lg mb-4">
                <svg class="w-5 h-5 animate-pulse" fill="currentColor" viewBox="0 0 20 20">
                    <path d="M2 10.5a1.5 1.5 0 113 0v6a1.5 1.5 0 01-3 0v-6zM6 10.333v5.43a2 2 0 001.106 1.79l.05.025A4 4 0 008.943 18h5.416a2 2 0 001.962-1.608l1.2-6A2 2 0 0015.56 8H12V4a2 2 0 00-2-2 1 1 0 00-1 1v.667a4 4 0 01-.8 2.4L6.8 7.933a4 4 0 00-.8 2.4z"/>
                </svg>
                <span class="text-sm font-bold uppercase tracking-wide">En Vivo</span>
            </div>

            <h2 class="text-3xl sm:text-4xl font-black mb-3">
                <span class="bg-gradient-to-r from-blue-600 via-indigo-600 to-purple-600 dark:from-blue-500 dark:via-indigo-500 dark:to-purple-500 bg-clip-text text-transparent">
                    Lo Que Está Pasando Ahora
                </span>
            </h2>
            <p class="text-gray-600 dark:text-gray-400 text-base sm:text-lg max-w-2xl mx-auto">
                Mirá la actividad en tiempo real de nuestra comunidad solidaria
            </p>
        </div>

        <!-- Activity Feed -->
        <div class="vertical-carousel relative bg-white dark:bg-gray-800 overflow-hidden rounded-2xl shadow-2xl">
            {{-- Fade overlays --}}
            <div class="absolute top-0 left-0 right-0 h-16 pointer-events-none fade-top z-10"></div>
            <div class="absolute bottom-0 left-0 right-0 h-16 pointer-events-none fade-bottom z-10"></div>

            <!-- Live indicator -->
            <div class="absolute top-4 right-4 z-20 flex items-center gap-2 bg-red-500 text-white px-3 py-1.5 rounded-full shadow-lg">
                <span class="relative flex h-2 w-2">
                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-white opacity-75"></span>
                    <span class="relative inline-flex rounded-full h-2 w-2 bg-white"></span>
                </span>
                <span class="text-xs font-bold">EN VIVO</span>
            </div>

            <div class="carousel-wrapper p-6">
                <div class="carousel-items space-y-3">
                    @foreach($recentActivities as $index => $activity)
                        @php
                            $userIdFromProps = $activity->getProperty('user_id');
                            $username = optional($activity->causer)->username ?? optional($activity->causer)->name ?? 'Invitado';

                            // Determine activity type and colors
                            $activityType = 'default';
                            $iconBg = 'bg-gray-100 dark:bg-gray-700';
                            $iconColor = 'text-gray-600 dark:text-gray-400';
                            $borderColor = 'border-gray-200 dark:border-gray-700';

                            if (str_contains(strtolower($activity->description), 'perdid')) {
                                $activityType = 'lost';
                                $iconBg = 'bg-red-100 dark:bg-red-900/30';
                                $iconColor = 'text-red-600 dark:text-red-500';
                                $borderColor = 'border-red-200 dark:border-red-800';
                            } elseif (str_contains(strtolower($activity->description), 'encontr')) {
                                $activityType = 'found';
                                $iconBg = 'bg-green-100 dark:bg-green-900/30';
                                $iconColor = 'text-green-600 dark:text-green-500';
                                $borderColor = 'border-green-200 dark:border-green-800';
                            } elseif (str_contains(strtolower($activity->description), 'avist')) {
                                $activityType = 'seen';
                                $iconBg = 'bg-blue-100 dark:bg-blue-900/30';
                                $iconColor = 'text-blue-600 dark:text-blue-500';
                                $borderColor = 'border-blue-200 dark:border-blue-800';
                            } elseif (str_contains(strtolower($activity->description), 'reuni')) {
                                $activityType = 'reunited';
                                $iconBg = 'bg-purple-100 dark:bg-purple-900/30';
                                $iconColor = 'text-purple-600 dark:text-purple-500';
                                $borderColor = 'border-purple-200 dark:border-purple-800';
                            }
                        @endphp

                        <div class="carousel-item group relative bg-gradient-to-r from-white to-gray-50 dark:from-gray-800 dark:to-gray-800 hover:from-blue-50 hover:to-purple-50 dark:hover:from-blue-900/20 dark:hover:to-purple-900/20 rounded-xl border-2 {{ $borderColor }} transition-all duration-300 hover:shadow-xl hover:scale-102 p-4">
                            <div class="flex items-start gap-4">
                                {{-- Activity Type Icon & User Avatar --}}
                                <div class="flex items-center gap-3 flex-shrink-0">
                                    <div class="w-12 h-12 {{ $iconBg }} rounded-full flex items-center justify-center {{ $iconColor }} group-hover:scale-110 transition-transform duration-300 shadow-md">
                                        @if($activityType === 'lost')
                                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                                            </svg>
                                        @elseif($activityType === 'found')
                                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                                            </svg>
                                        @elseif($activityType === 'seen')
                                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                            </svg>
                                        @elseif($activityType === 'reunited')
                                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                            </svg>
                                        @else
                                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                            </svg>
                                        @endif
                                    </div>
                                    <div class="ring-2 ring-white dark:ring-gray-700 rounded-full shadow-sm">
                                        <x-user-avatar :user="$activity->causer" :size="32" />
                                    </div>
                                </div>

                                {{-- Content --}}
                                <div class="flex-1 min-w-0">
                                    <div class="text-sm sm:text-base text-gray-800 dark:text-gray-200 leading-relaxed">
                                        <span class="font-medium">{{ $activity->description }}</span>

                                        @if($userIdFromProps)
                                            <a href="{{ route('user.profile.public', $userIdFromProps) }}"
                                               class="inline-flex items-center gap-1 text-blue-600 dark:text-blue-400 font-bold hover:text-blue-800 dark:hover:text-blue-300 transition-colors">
                                               de {{ $username }}
                                               <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                   <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                               </svg>
                                            </a>
                                        @endif

                                        @if($activity->subject_type === \App\Models\Pet::class && $activity->subject)
                                            <a href="{{ route('pet.profile', $activity->subject->id) }}"
                                               class="inline-flex items-center gap-1 text-pink-600 dark:text-pink-400 font-bold hover:text-pink-800 dark:hover:text-pink-300 transition-colors">
                                               {{ $activity->subject->name ?? 'S/N' }}
                                               <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                   <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                               </svg>
                                            </a>
                                        @endif
                                    </div>

                                    <time class="text-xs text-gray-500 dark:text-gray-400 mt-1 flex items-center gap-1" title="{{ $activity->created_at }}">
                                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                        </svg>
                                        {{ $activity->created_at->diffForHumans() }}
                                    </time>
                                </div>

                                {{-- Hover indicator --}}
                                <div class="opacity-0 group-hover:opacity-100 transition-opacity duration-300">
                                    <svg class="w-5 h-5 text-gray-400 dark:text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                    </svg>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Call to Action -->
        <div class="mt-8 text-center">
            <a href="{{ route('feed') }}"
               class="group inline-flex items-center gap-2 px-6 py-3 bg-gradient-to-r from-blue-500 to-purple-500 hover:from-blue-600 hover:to-purple-600 dark:from-blue-600 dark:to-purple-600 dark:hover:from-blue-700 dark:hover:to-purple-700 text-white font-bold rounded-xl shadow-lg hover:shadow-xl transform hover:scale-105 transition-all duration-300">
                <span>Ver Todas la Actividad</span>
                <svg class="w-5 h-5 group-hover:translate-x-1 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
                </svg>
            </a>
        </div>
    </div>
</section>


@push('head')
<style @cspNonce>
    .vertical-carousel {
        position: relative;
        width: 100%;
        overflow: hidden;
    }

    .carousel-wrapper {
        height: 400px;
        position: relative;
        overflow: hidden;
    }

    .carousel-items {
        display: flex;
        flex-direction: column;
        transition: transform 0.8s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .carousel-item {
        display: flex;
        align-items: start;
    }

    /* Improved hover scale */
    .hover\:scale-102:hover {
        transform: scale(1.02);
    }

    /* Fade overlays with dark mode support */
    .fade-top {
        background: linear-gradient(to bottom,
            rgb(255, 255, 255) 0%,
            rgba(255, 255, 255, 0) 100%);
    }

    .fade-bottom {
        background: linear-gradient(to top,
            rgb(255, 255, 255) 0%,
            rgba(255, 255, 255, 0) 100%);
    }

    @media (prefers-color-scheme: dark) {
        .fade-top {
            background: linear-gradient(to bottom,
                rgb(31, 41, 55) 0%,
                rgba(31, 41, 55, 0) 100%);
        }

        .fade-bottom {
            background: linear-gradient(to top,
                rgb(31, 41, 55) 0%,
                rgba(31, 41, 55, 0) 100%);
        }
    }

    /* Ensure dark mode works with .dark class too */
    .dark .fade-top {
        background: linear-gradient(to bottom,
            rgb(31, 41, 55) 0%,
            rgba(31, 41, 55, 0) 100%);
    }

    .dark .fade-bottom {
        background: linear-gradient(to top,
            rgb(31, 41, 55) 0%,
            rgba(31, 41, 55, 0) 100%);
    }
</style>
@endpush


@push('scripts')
<script @cspNonce>
    document.addEventListener('DOMContentLoaded', function () {
        const carousel = document.querySelector('.vertical-carousel');
        if (!carousel) return;

        const itemsContainer = carousel.querySelector('.carousel-items');
        const items = carousel.querySelectorAll('.carousel-item');

        if (!items || items.length === 0) return;

        let currentIndex = 0;
        let autoScrollInterval;
        let isPaused = false;

        const totalItems = items.length;
        const scrollDelay = 3000; // 3 seconds between scrolls

        function updateCarousel(smooth = true) {
            if (!items[0]) return;

            const itemHeight = items[0].offsetHeight;
            const gap = 12; // 3 * 4px (space-y-3 = 0.75rem = 12px)
            const totalHeight = (itemHeight + gap);

            if (smooth) {
                itemsContainer.style.transition = 'transform 0.8s cubic-bezier(0.4, 0, 0.2, 1)';
            } else {
                itemsContainer.style.transition = 'none';
            }

            itemsContainer.style.transform = `translateY(-${currentIndex * totalHeight}px)`;
        }

        function nextItem() {
            if (isPaused) return;

            currentIndex++;

            // If we've reached the end, loop back to start
            if (currentIndex >= totalItems) {
                // Smoothly scroll to the end
                updateCarousel(true);

                // After animation completes, instantly reset to beginning
                setTimeout(() => {
                    if (isPaused) return;
                    currentIndex = 0;
                    updateCarousel(false);
                }, 800);
            } else {
                // Normal scroll
                updateCarousel(true);
            }
        }

        function startAutoScroll() {
            stopAutoScroll(); // Clear any existing interval
            isPaused = false;
            autoScrollInterval = setInterval(nextItem, scrollDelay);
        }

        function stopAutoScroll() {
            isPaused = true;
            if (autoScrollInterval) {
                clearInterval(autoScrollInterval);
                autoScrollInterval = null;
            }
        }

        // Pause on hover
        carousel.addEventListener('mouseenter', stopAutoScroll);
        carousel.addEventListener('mouseleave', startAutoScroll);

        // Handle window resize
        let resizeTimeout;
        window.addEventListener('resize', function() {
            clearTimeout(resizeTimeout);
            resizeTimeout = setTimeout(() => {
                updateCarousel(false);
            }, 100);
        });

        // Initialize
        updateCarousel(false);
        startAutoScroll();
    });
</script>
@endpush

