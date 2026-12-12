@props(['ads'])

@if($ads->isNotEmpty())
    <div
        x-data="{ active: 0, total: {{ $ads->count() }} }"
        x-init="setInterval(() => active = (active + 1) % total, 15000)"
        class="ad-banner max-w-md mx-auto my-3 md:my-6 bg-gradient-to-br from-white via-gray-50 to-blue-50 shadow-md md:shadow-lg rounded md:rounded-xl overflow-hidden relative border border-gray-200/50"
    >
        {{-- Header with gradient --}}
        <div class="bg-gradient-to-r from-blue-600 via-blue-500 to-indigo-600 text-sm text-white font-bold px-3 md:px-4 py-3 md:py-2.5 flex items-center justify-center gap-2">
            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20">
                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
            </svg>
            <span>AGRADECEMOS SU APOYO</span>
        </div>

        {{-- Ads --}}
        <div class="relative h-64 flex items-center justify-center bg-gradient-to-br from-white to-gray-50 overflow-hidden">
            @foreach ($ads as $index => $ad)
                <a
                    href="{{ route('ads.click', $ad) }}"
                    target="_blank"
                    rel="noopener"
                    x-show="active === {{ $index }}"
                    x-transition.opacity.duration.500ms
                    class="absolute inset-0 flex items-center justify-center group"
                >
                    <img
                        src="{{ asset('storage/' . $ad->image_path) }}"
                        alt="{{ $ad->title }}"
                        title="{{ $ad->title }}"
                        class="max-h-60 object-contain transition-all duration-500 group-hover:scale-105 group-hover:brightness-105"
                    />

                    {{-- Category Badge Overlay (top-left) --}}
                    @if($ad->category)
                        <div class="absolute top-2 md:top-3 left-2 md:left-3 bg-gradient-to-r from-blue-600 to-indigo-600 text-white text-xs font-bold px-2.5 md:px-3 py-1 md:py-1.5 rounded-full md:rounded-full shadow-lg backdrop-blur-sm bg-opacity-95 border border-white/20">
                            {{ $ad->category }}
                        </div>
                    @endif

                    {{-- Title Overlay (bottom) --}}
                    <div class="absolute bottom-0 left-0 right-0 px-3 md:px-4 py-2 md:py-2.5">
                        <h3 class="text-gray-400 font-semibold text-sm md:text-base">
                            {{ $ad->title }}
                        </h3>
                    </div>
                </a>
            @endforeach
        </div>

        {{-- Indicators with modern style --}}
        <div class="flex justify-center gap-1.5 md:gap-2 py-2 md:py-3 bg-white/50 backdrop-blur-sm">
            <template x-for="i in total" :key="i">
                <div
                    class="h-1.5 rounded-full cursor-pointer transition-all duration-300"
                    :class="active === (i-1) ? 'w-8 bg-gradient-to-r from-orange-100 to-yellow-100' : 'w-1.5 bg-gray-300 hover:bg-gray-400'"
                    @click="active = i-1"
                ></div>
            </template>
        </div>
    </div>
@endif
