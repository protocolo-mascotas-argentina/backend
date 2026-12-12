@if ($ad)
    <div class="ad-banner max-w-md mx-auto my-4 border border-gray-300 bg-white shadow-sm rounded overflow-hidden">
        <div class="bg-gray-100 text-xs text-gray-600 font-semibold px-3 py-1 border-b border-gray-200">
            PUBLICIDAD
        </div>

        <a href="{{ route('ads.click', $ad) }}" target="_blank" rel="noopener" class="block">
            <img
                src="{{ asset('storage/' . $ad->image_path) }}"
                alt="{{ $ad->title }}" title="{{ $ad->title }}"
                class="w-full h-auto max-h-64 object-contain transition hover:scale-105 duration-200"
            />
        </a>
    </div>
@endif
