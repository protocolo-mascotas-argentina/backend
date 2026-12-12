@if($show)
    @if($variant === 'inline')
        <a href="{{ $url }}"
           {{ $attributes->merge(['class' => 'dui-btn dui-btn-block h-auto min-h-0 flex-nowrap gap-3 border border-pink-400/60 bg-base-100 py-2.5 text-base-content hover:border-pink-500 hover:bg-pink-500/10']) }}>
            <svg class="h-5 w-5 shrink-0 text-pink-500" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" />
            </svg>
            <span class="flex min-w-0 flex-col items-start leading-tight">
                <span class="truncate font-bold">{{ $headline }}</span>
                <span class="text-xs font-normal text-base-content/60">{{ $label }}</span>
            </span>
        </a>
    @elseif($variant === 'compact')
        <a href="{{ $url }}" class="dui-btn dui-btn-sm gap-2 border border-pink-400/60 bg-base-100 text-base-content hover:border-pink-500 hover:bg-pink-500/10">
            <svg class="h-4 w-4 text-pink-500" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" />
            </svg>
            {{ $label }}
        </a>
    @else
        <div class="post-card dui-card rounded-2xl border border-base-300 border-l-4 border-l-pink-400 bg-base-100 p-4">
            <div class="flex items-start gap-3">
                <svg class="h-6 w-6 shrink-0 text-pink-500" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" />
                </svg>
                <div class="min-w-0">
                    <p class="font-bold text-base-content">{{ $headline }}</p>
                    <p class="mt-1 text-sm text-base-content/70">{{ $subline }}</p>
                </div>
            </div>

            <a href="{{ $url }}"
               class="dui-btn dui-btn-block mt-3 h-auto min-h-0 gap-2 border border-pink-400/60 bg-base-100 py-2.5 text-base-content hover:border-pink-500 hover:bg-pink-500/10">
                <svg class="h-5 w-5 text-pink-500" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 20.25c4.97 0 9-3.694 9-8.25s-4.03-8.25-9-8.25S3 7.444 3 12c0 2.104.859 4.023 2.273 5.48.432.447.74 1.04.586 1.641a4.5 4.5 0 0 1-.923 1.785A5.969 5.969 0 0 0 6 20.719c1.084 0 2.11-.288 2.99-.791a9.16 9.16 0 0 0 3.01.322Z" />
                </svg>
                {{ $label }}
            </a>
        </div>
    @endif
@endif
