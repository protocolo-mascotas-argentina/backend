<div class="swiper-slide flex justify-center items-center text-center" style="background-color: {{ $bgColor ?? '#fff' }}; height: 100vh;">
    <div class="flex flex-col justify-center items-center p-10 w-full max-w-lg">
        <img src="{{ $icon ?? 'https://cdn-icons-png.flaticon.com/512/616/616554.png' }}"
             alt="Icon"
             class="w-20 h-20 sm:w-24 sm:h-24 object-contain mb-5 max-w-xs mb-10">
        <h2 class="text-gray-800 text-3xl font-bold mb-4">{{ $title ?? 'Default Title' }}</h2>
        @markdown($paragraph ?? '')

        @if(isset($ctaText) && isset($ctaLink))
            <a href="{{ $ctaLink }}" target="_blank" class="mt-5 px-5 py-3 bg-orange-500 text-white rounded-md text-2xl font-bold hover:bg-orange-600 transition">
                {{ $ctaText }}
            </a>
        @endif
    </div>
</div>
