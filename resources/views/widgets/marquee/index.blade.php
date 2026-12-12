<section id="petMarqueeWidget" class="relative pb-2 bg-gray-50 dark:bg-gray-950 overflow-hidden">
    <div id="petMarqueeContainer" class="space-y-1 opacity-0 transition-opacity duration-700">
        {{-- Rows injected by JS --}}
    </div>
</section>

<style @cspNonce>
    .marquee-row {
        display: flex;
        width: max-content;
        will-change: transform;
    }
    .marquee-row-left {
        animation: marquee-scroll-left var(--duration) linear infinite;
    }
    .marquee-row-right {
        animation: marquee-scroll-right var(--duration) linear infinite;
    }
    @keyframes marquee-scroll-left {
        0% { transform: translateX(0); }
        100% { transform: translateX(-50%); }
    }
    @keyframes marquee-scroll-right {
        0% { transform: translateX(-50%); }
        100% { transform: translateX(0); }
    }
    .marquee-thumb {
        width: 48px;
        height: 48px;
        object-fit: cover;
        border-radius: 6px;
        flex-shrink: 0;
        filter: saturate(0.3);
        transition: filter 0.3s ease;
    }
    .marquee-thumb:hover,
    .marquee-thumb:active,
    .marquee-thumb.saturated {
        filter: saturate(1);
    }
    @media (min-width: 640px) {
        .marquee-thumb {
            width: 56px;
            height: 56px;
        }
    }
    .marquee-wrapper {
        overflow: hidden;
        -webkit-mask-image: linear-gradient(to right, transparent, black 5%, black 95%, transparent);
        mask-image: linear-gradient(to right, transparent, black 5%, black 95%, transparent);
    }
</style>

<script @cspNonce>
    (() => {
        const petMarqueeObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    loadPetMarquee();
                    petMarqueeObserver.unobserve(entry.target);
                }
            });
        }, { rootMargin: '300px' });

        document.addEventListener('DOMContentLoaded', () => {
            const widget = document.getElementById('petMarqueeWidget');
            if (!widget) {
                return;
            }

            petMarqueeObserver.observe(widget);
        });

        function loadPetMarquee() {
            fetch("{{ route('widgets.marquee.index') }}", {
                headers: { 'Accept': 'application/json' },
            })
            .then(r => r.json())
            .then(data => {
                if (!data.success || !data.thumbnails.length) return;

                const container = document.getElementById('petMarqueeContainer');
                const thumbs = data.thumbnails;
                const rows = 3;
                const perRow = Math.ceil(thumbs.length / rows);

                for (let i = 0; i < rows; i++) {
                    const rowThumbs = thumbs.slice(i * perRow, (i + 1) * perRow);
                    if (!rowThumbs.length) continue;

                    const direction = i % 2 === 0 ? 'left' : 'right';
                    const secondsPerThumb = 3;
                    const duration = Math.max(30, rowThumbs.length * secondsPerThumb) + (i * 10);

                    const wrapper = document.createElement('div');
                    wrapper.className = 'marquee-wrapper';

                    const track = document.createElement('div');
                    track.className = `marquee-row marquee-row-${direction}`;
                    track.style.setProperty('--duration', `${duration}s`);
                    track.style.gap = '4px';

                    const allThumbs = [...rowThumbs, ...rowThumbs];

                    allThumbs.forEach(url => {
                        const img = document.createElement('img');
                        img.src = url;
                        img.alt = '';
                        img.className = 'marquee-thumb';
                        img.loading = 'lazy';
                        img.decoding = 'async';
                        img.addEventListener('pointerenter', () => {
                            img.classList.add('saturated');
                            setTimeout(() => img.classList.remove('saturated'), 30000);
                        });
                        track.appendChild(img);
                    });

                    wrapper.appendChild(track);
                    container.appendChild(wrapper);
                }

                container.style.opacity = '1';

                setInterval(() => {
                    const allThumbs = container.querySelectorAll('.marquee-thumb:not(.saturated)');
                    if (!allThumbs.length) return;
                    const randomThumb = allThumbs[Math.floor(Math.random() * allThumbs.length)];
                    randomThumb.classList.add('saturated');
                    setTimeout(() => randomThumb.classList.remove('saturated'), 30000);
                }, 3000);
            })
            .catch(err => console.error('Pet marquee error:', err));
        }
    })();
</script>
