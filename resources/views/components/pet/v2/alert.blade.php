<div class="post-card dui-card rounded-2xl border-l-4 p-4 text-base-content {{ $classes }}">
    <div class="flex items-start gap-3">
        <svg class="h-6 w-6 shrink-0 {{ $iconClasses }}" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
            {!! $icon !!}
        </svg>
        <div class="min-w-0 flex-1">
            <h2 class="text-base font-bold">{{ $title }}</h2>
            @if($message)
                <p class="mt-1 text-sm leading-relaxed text-base-content/80">{{ $message }}</p>
            @endif
            @if(trim($slot))
                <div class="mt-2 text-sm leading-relaxed text-base-content/80">{{ $slot }}</div>
            @endif
        </div>
    </div>
</div>
