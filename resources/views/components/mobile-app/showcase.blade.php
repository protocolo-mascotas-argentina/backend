{{-- Fades through the screens; holds still when the visitor prefers less motion. --}}
<figure {{ $attributes->merge(['class' => 'relative flex flex-col items-center']) }}
        data-mobile-app-showcase
        x-data="{
            current: 0,
            captions: @js(array_column($screens, 'caption')),
            total: {{ count($screens) }},
            timer: null,
            init() {
                if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;

                this.start();
            },
            start() {
                clearInterval(this.timer);
                this.timer = setInterval(() => {
                    if (document.hidden) return;
                    this.current = (this.current + 1) % this.total;
                }, {{ $interval }});
            },
            show(index) {
                this.current = index;
                if (this.timer) this.start();
            },
            destroy() {
                clearInterval(this.timer);
            },
        }">
    <div aria-hidden="true" class="pointer-events-none absolute inset-x-0 top-1/4 -z-10 mx-auto h-2/3 w-3/4 rounded-full bg-primary/25 blur-3xl"></div>

    <div class="relative w-full rounded-[2.6rem] bg-gray-950 p-2 pt-7 shadow-2xl shadow-gray-900/30 ring-1 ring-white/10">
        <span aria-hidden="true" class="absolute left-1/2 top-3 h-1.5 w-14 -translate-x-1/2 rounded-full bg-gray-700"></span>
        <span aria-hidden="true" class="absolute -right-[3px] top-28 h-14 w-[3px] rounded-r bg-gray-800"></span>
        <span aria-hidden="true" class="absolute -left-[3px] top-24 h-8 w-[3px] rounded-l bg-gray-800"></span>
        <span aria-hidden="true" class="absolute -left-[3px] top-36 h-8 w-[3px] rounded-l bg-gray-800"></span>

        <div class="relative aspect-[576/1164] overflow-hidden rounded-[2rem] bg-gray-100">
            @foreach($screens as $index => $screen)
                <img src="{{ $screen['src'] }}"
                     alt="{{ $screen['caption'] }}"
                     width="576"
                     height="1164"
                     decoding="async"
                     @if($index > 0) loading="lazy" @endif
                     :class="{ 'opacity-0': current !== {{ $index }} }"
                     :aria-hidden="current !== {{ $index }}"
                     @class(['absolute inset-0 h-full w-full object-cover transition-opacity duration-1000 ease-in-out', 'opacity-0' => $index > 0])>
            @endforeach
        </div>
    </div>

    <figcaption class="mt-5 flex flex-col items-center gap-3">
        <span class="h-5 text-sm font-medium text-base-content/70"
              x-text="captions[current]">{{ $screens[0]['caption'] }}</span>

        <span class="flex items-center gap-1.5">
            @foreach($screens as $index => $screen)
                <button type="button"
                        @click="show({{ $index }})"
                        :class="{ 'w-5 bg-primary': current === {{ $index }}, 'w-1.5 bg-base-content/20 hover:bg-base-content/40': current !== {{ $index }} }"
                        :aria-current="current === {{ $index }}"
                        @class(['h-1.5 rounded-full transition-all duration-300', 'w-5 bg-primary' => $index === 0, 'w-1.5 bg-base-content/20 hover:bg-base-content/40' => $index > 0])
                        aria-label="Ver: {{ $screen['caption'] }}"></button>
            @endforeach
        </span>
    </figcaption>
</figure>
