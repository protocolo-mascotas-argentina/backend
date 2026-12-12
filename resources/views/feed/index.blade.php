@extends('layouts.feed')

@section('title', 'Feed / Noticias')

@section('content')

<!-- Desktop Header -->
<div class="hidden md:block max-w-3xl mx-auto px-4 pt-6 pb-4">
    <div class="flex items-center gap-3">
        <div class="w-12 h-12 bg-gradient-to-r from-blue-500 to-purple-500 rounded-full flex items-center justify-center text-white text-2xl shadow-lg">
            📡
        </div>
        <div>
            <h1 class="text-2xl md:text-3xl font-bold text-gray-800 dark:text-gray-100">
                Feed de Misión Mascota
            </h1>
            <p class="text-sm text-gray-600 dark:text-gray-400">
                Actividad en tiempo real de la comunidad
            </p>
        </div>
    </div>
</div>

<div id="feed-container"
     class="snap-y snap-mandatory h-screen overflow-y-scroll overscroll-y-contain
            md:snap-none md:h-auto md:max-w-3xl md:mx-auto md:space-y-4 md:px-4 md:pb-8">
    <!-- Feed items will be inserted here -->
    <div id="feed-loading"></div>
</div>

<style @cspNonce>
/* Smooth snap scrolling */
#feed-container {
    scroll-behavior: smooth;
    -webkit-overflow-scrolling: touch;
}

/* Prevent layout shift on load */
.snap-start {
    scroll-margin-top: 0;
}

/* Better mobile viewport handling for iOS */
@supports (-webkit-touch-callout: none) {
    #feed-container {
        height: -webkit-fill-available;
    }
}

/* Hide scrollbar on mobile for cleaner look */
@media (max-width: 768px) {
    #feed-container::-webkit-scrollbar {
        display: none;
    }
    #feed-container {
        -ms-overflow-style: none;
        scrollbar-width: none;
    }
}

/* Fade-in animation for new cards */
@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(20px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.feed-card {
    animation: fadeInUp 0.5s ease-out forwards;
}

/* Stagger animation for multiple cards */
.feed-card:nth-child(n) {
    animation-delay: calc(0.05s * (var(--card-index, 0)));
}

/* Loading spinner animation */
@keyframes spin {
    to { transform: rotate(360deg); }
}

.loading-spinner {
    animation: spin 1s linear infinite;
}

/* Pulse animation for loading text */
@keyframes pulse {
    0%, 100% { opacity: 1; }
    50% { opacity: 0.5; }
}

.loading-pulse {
    animation: pulse 1.5s ease-in-out infinite;
}
</style>

<script @cspNonce>
// Activity type configuration
const activityTypes = {
    lost: {
        label: 'Perdido',
        emoji: '🚨',
        borderClass: 'border-l-4 border-red-500 dark:border-red-400',
        gradientClass: 'from-red-50 to-white dark:from-red-900/20 dark:to-gray-800',
        iconBg: 'bg-red-100 dark:bg-red-900/30',
        iconText: 'text-red-600 dark:text-red-400',
        badgeClass: 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-400'
    },
    found: {
        label: 'Tránsito',
        emoji: '❤️',
        borderClass: 'border-l-4 border-green-500 dark:border-green-400',
        gradientClass: 'from-green-50 to-white dark:from-green-900/20 dark:to-gray-800',
        iconBg: 'bg-green-100 dark:bg-green-900/30',
        iconText: 'text-green-600 dark:text-green-400',
        badgeClass: 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400'
    },
    seen: {
        label: 'Avistaje',
        emoji: '👁️',
        borderClass: 'border-l-4 border-blue-500 dark:border-blue-400',
        gradientClass: 'from-blue-50 to-white dark:from-blue-900/20 dark:to-gray-800',
        iconBg: 'bg-blue-100 dark:bg-blue-900/30',
        iconText: 'text-blue-600 dark:text-blue-400',
        badgeClass: 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400'
    },
    reunited: {
        label: 'Reencuentro',
        emoji: '🎉',
        borderClass: 'border-l-4 border-purple-500 dark:border-purple-400',
        gradientClass: 'from-purple-50 to-white dark:from-purple-900/20 dark:to-gray-800',
        iconBg: 'bg-purple-100 dark:bg-purple-900/30',
        iconText: 'text-purple-600 dark:text-purple-400',
        badgeClass: 'bg-purple-100 text-purple-800 dark:bg-purple-900/30 dark:text-purple-400'
    },
    comment: {
        label: 'Comentario',
        emoji: '💬',
        borderClass: 'border-l-4 border-yellow-500 dark:border-yellow-400',
        gradientClass: 'from-yellow-50 to-white dark:from-yellow-900/20 dark:to-gray-800',
        iconBg: 'bg-yellow-100 dark:bg-yellow-900/30',
        iconText: 'text-yellow-600 dark:text-yellow-400',
        badgeClass: 'bg-yellow-100 text-yellow-800 dark:bg-yellow-900/30 dark:text-yellow-400'
    },
    adoption: {
        label: 'Adopción',
        emoji: '🏠',
        borderClass: 'border-l-4 border-pink-500 dark:border-pink-400',
        gradientClass: 'from-pink-50 to-white dark:from-pink-900/20 dark:to-gray-800',
        iconBg: 'bg-pink-100 dark:bg-pink-900/30',
        iconText: 'text-pink-600 dark:text-pink-400',
        badgeClass: 'bg-pink-100 text-pink-800 dark:bg-pink-900/30 dark:text-pink-400'
    },
    support: {
        label: 'Apoyo Solidario',
        emoji: '💗',
        borderClass: 'border-l-4 border-pink-400 dark:border-pink-300',
        gradientClass: 'from-pink-50 to-white dark:from-pink-900/20 dark:to-gray-800',
        iconBg: 'bg-pink-100 dark:bg-pink-900/30',
        iconText: 'text-pink-600 dark:text-pink-400',
        badgeClass: 'bg-pink-100 text-pink-800 dark:bg-pink-900/30 dark:text-pink-400'
    },
    info: {
        label: 'Info',
        emoji: 'ℹ️',
        borderClass: 'border-l-4 border-indigo-500 dark:border-indigo-400',
        gradientClass: 'from-indigo-50 to-white dark:from-indigo-900/20 dark:to-gray-800',
        iconBg: 'bg-indigo-100 dark:bg-indigo-900/30',
        iconText: 'text-indigo-600 dark:text-indigo-400',
        badgeClass: 'bg-indigo-100 text-indigo-800 dark:bg-indigo-900/30 dark:text-indigo-400'
    },
    hit: {
        label: 'Visita',
        emoji: '🔍',
        borderClass: 'border-l-4 border-orange-500 dark:border-orange-400',
        gradientClass: 'from-orange-50 to-white dark:from-orange-900/20 dark:to-gray-800',
        iconBg: 'bg-orange-100 dark:bg-orange-900/30',
        iconText: 'text-orange-600 dark:text-orange-400',
        badgeClass: 'bg-orange-100 text-orange-800 dark:bg-orange-900/30 dark:text-orange-400'
    },
    generic: {
        label: 'Actividad',
        emoji: '📌',
        borderClass: 'border-l-4 border-gray-400 dark:border-gray-500',
        gradientClass: 'from-gray-50 to-white dark:from-gray-800 dark:to-gray-800',
        iconBg: 'bg-gray-100 dark:bg-gray-700',
        iconText: 'text-gray-600 dark:text-gray-400',
        badgeClass: 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-400'
    }
};

let nextPageUrl = "{{ route('api.feed') }}";
let isLoading = false;
let debounceTimer = null;

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

function renderCard(post, index = 0) {
    const type = activityTypes[post.type] || activityTypes.generic;
    const safeTitle = escapeHtml(post.title || 'Sin título');
    const safeDescription = escapeHtml(post.description || '');
    const safeZone = escapeHtml(post.zone || '');

    return `
        <article class="feed-card snap-start snap-always md:snap-none md:p-0" style="--card-index: ${index}">
            <!-- Card wrapper -->
            <div class="flex flex-col bg-gradient-to-br ${type.gradientClass}
                        h-[92dvh] md:h-auto md:min-h-0 md:max-h-none md:rounded-xl shadow-xl border-2 ${type.borderClass}
                        hover:shadow-2xl transition-all duration-300">

                <!-- Header: Icon + Type Badge + Timestamp -->
                <div class="flex items-center justify-between px-3 py-2 md:p-4 border-b border-gray-200 dark:border-gray-700 flex-shrink-0">
                    <div class="flex items-center gap-2">
                        <div class="w-9 h-9 md:w-10 md:h-10 ${type.iconBg} rounded-full
                                    flex items-center justify-center text-lg md:text-xl">
                            ${type.emoji}
                        </div>
                        <span class="text-xs font-bold uppercase tracking-wide ${type.iconText}">
                            ${type.label}
                        </span>
                    </div>
                    <time class="text-xs text-gray-500 dark:text-gray-400"
                          title="${new Date(post.timestamp).toLocaleString()}">
                        ${post.timestamp_human}
                    </time>
                </div>

                <!-- Image Section (if photo exists) -->
                ${post.photo ? `
                    <div class="relative bg-gray-100 dark:bg-gray-700 flex items-center justify-center flex-shrink-0">
                        <img src="${post.photo}"
                             alt="${safeTitle}"
                             class="w-full max-h-[35dvh] md:max-h-72 object-contain"
                             loading="lazy"
                             data-hide-parent-on-error />
                        ${post.pet_id ? `
                            <div class="absolute top-2 left-2 bg-black/70 text-white text-xs
                                        font-mono px-2 py-1 rounded">
                                MMN ${post.pet_id}
                            </div>
                        ` : ''}
                    </div>
                ` : ''}

                <!-- Content -->
                <div class="flex-1 min-h-0 px-3 py-3 md:p-6 overflow-y-auto overscroll-contain">
                    <h2 class="text-lg md:text-2xl font-bold mb-2 text-gray-800 dark:text-gray-100">
                        ${safeTitle}
                    </h2>

                    ${post.zone ? `
                        <p class="text-sm md:text-base text-gray-600 dark:text-gray-400 mb-2 flex items-center gap-1">
                            <span>📍</span>
                            <span>${safeZone}</span>
                        </p>
                    ` : ''}

                    <p class="text-sm md:text-lg text-gray-700 dark:text-gray-300 leading-relaxed">
                        ${safeDescription}
                    </p>

                    ${post.status ? `
                        <div class="mt-3">
                            <span class="inline-block ${type.badgeClass} text-xs px-2 py-1 rounded-full font-semibold">
                                ${escapeHtml(post.status)}
                            </span>
                        </div>
                    ` : ''}
                </div>

                <!-- Footer: Action Button -->
                <div class="px-3 py-3 md:p-6 border-t border-gray-200 dark:border-gray-700 flex-shrink-0">
                    <a href="${post.url || '#'}"
                       class="block w-full text-center py-2.5 md:py-3 px-4 bg-gradient-to-r from-blue-500 to-purple-500
                              dark:from-blue-600 dark:to-purple-600 text-white text-base md:text-base font-semibold rounded-lg
                              shadow-md hover:shadow-lg transform hover:scale-105 transition-all duration-200">
                        Ver Detalles →
                    </a>
                </div>
            </div>
        </article>
    `;
}

function renderSkeleton() {
    return `
        <div class="snap-start snap-always md:snap-none md:p-0 animate-pulse">
            <div class="h-[92dvh] md:h-56 bg-gray-200 dark:bg-gray-700 md:rounded-xl"></div>
        </div>
    `;
}

function renderLoadingIndicator() {
    return `
        <div class="flex flex-col items-center justify-center p-8 gap-4 min-h-[200px] md:min-h-0">
            <div class="relative w-16 h-16">
                <div class="absolute inset-0 border-4 border-blue-200 dark:border-blue-900 rounded-full"></div>
                <div class="absolute inset-0 border-4 border-blue-500 dark:border-blue-400 rounded-full border-t-transparent loading-spinner"></div>
            </div>
            <p class="text-sm text-gray-600 dark:text-gray-400 loading-pulse font-medium">
                Cargando más actividades...
            </p>
        </div>
    `;
}

async function loadFeed() {
    if (!nextPageUrl || isLoading) return;

    isLoading = true;

    // Get current card count for animation index
    const currentCardCount = document.getElementById('feed-container').children.length;

    // Show loading indicator
    if (currentCardCount === 0) {
        document.getElementById('feed-loading').innerHTML = renderSkeleton() + renderSkeleton();
    } else {
        document.getElementById('feed-loading').innerHTML = renderLoadingIndicator();
    }

    try {
        const res = await fetch(nextPageUrl);

        if (res.status === 429) {
            document.getElementById('feed-loading').innerHTML = `
                <div class="flex flex-col items-center justify-center p-8 text-center">
                    <div class="text-6xl mb-4">⏱️</div>
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-100 mb-2">
                        Un momento por favor
                    </h3>
                    <p class="text-gray-600 dark:text-gray-400">
                        Estás cargando muy rápido. Esperá unos segundos...
                    </p>
                </div>
            `;
            isLoading = false;
            return;
        }

        if (res.status === 401) {
            document.getElementById('feed-loading').innerHTML = `
                <div class="flex flex-col items-center justify-center p-8 text-center">
                    <div class="text-6xl mb-4">🔒</div>
                    <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-100 mb-2">
                        Acceso restringido
                    </h3>
                    <p class="text-gray-600 dark:text-gray-400 mb-4">
                        Necesitás estar autenticado para ver el feed
                    </p>
                    <a href="/login" class="px-6 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 transition">
                        Iniciar Sesión
                    </a>
                </div>
            `;
            return;
        }

        if (!res.ok) throw new Error('Error de red');

        const json = await res.json();

        // Append new cards with fade-in animation (before loading indicator)
        const loadingDiv = document.getElementById('feed-loading');
        json.data.forEach((post, index) => {
            const cardHtml = renderCard(post, index);
            const tempDiv = document.createElement('div');
            tempDiv.innerHTML = cardHtml;
            const cardElement = tempDiv.firstElementChild;
            // Insert before loading indicator
            document.getElementById('feed-container').insertBefore(cardElement, loadingDiv);
        });

        nextPageUrl = json.next_page_url;

        if (nextPageUrl) {
            // Clear loading indicator after cards are added
            document.getElementById('feed-loading').innerHTML = '';
        } else {
            document.getElementById('feed-loading').innerHTML = `
                <div class="text-center py-8 px-4 text-gray-500 dark:text-gray-400">
                    <p class="text-lg mb-2">✨ Llegaste al final</p>
                    <p class="text-sm">No hay más contenido por ahora</p>
                </div>
            `;
        }

    } catch (err) {
        console.error('Error loading feed:', err);
        document.getElementById('feed-loading').innerHTML = `
            <div class="flex flex-col items-center justify-center p-8 text-center">
                <div class="text-6xl mb-4">⚠️</div>
                <h3 class="text-lg font-semibold text-gray-800 dark:text-gray-100 mb-2">
                    No pudimos cargar el contenido
                </h3>
                <p class="text-gray-600 dark:text-gray-400 mb-4">
                    Verificá tu conexión e intentá nuevamente
                </p>
                <button data-reload
                        class="px-6 py-2 bg-blue-500 text-white rounded-lg hover:bg-blue-600 transition">
                    Reintentar
                </button>
            </div>
        `;
    } finally {
        isLoading = false;
    }
}

function handleScroll() {
    if (debounceTimer) clearTimeout(debounceTimer);

    debounceTimer = setTimeout(() => {
        const container = document.getElementById('feed-container');
        const scrollPosition = container.scrollTop + container.clientHeight;
        const scrollHeight = container.scrollHeight;

        // Load more when near bottom (500px threshold for better detection)
        if (scrollPosition >= scrollHeight - 500) {
            loadFeed();
        }
    }, 200);
}

// Intersection Observer for more reliable infinite scroll
let observer = null;

function setupIntersectionObserver() {
    const loadingDiv = document.getElementById('feed-loading');

    if (!loadingDiv) {
        console.error('feed-loading div not found!');
        return;
    }

    // Create observer that triggers when loading div is visible
    observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting && nextPageUrl && !isLoading) {
                loadFeed();
            }
        });
    }, {
        root: document.getElementById('feed-container'),
        rootMargin: '200px', // Trigger 200px before it's actually visible
        threshold: 0.1
    });

    observer.observe(loadingDiv);
}

// Event listeners
const feedContainer = document.getElementById('feed-container');
if (feedContainer) {
    feedContainer.addEventListener('scroll', handleScroll);
}

document.addEventListener('DOMContentLoaded', () => {
    loadFeed();

    // Setup intersection observer after a short delay to ensure DOM is ready
    setTimeout(setupIntersectionObserver, 500);
});
</script>
@endsection
