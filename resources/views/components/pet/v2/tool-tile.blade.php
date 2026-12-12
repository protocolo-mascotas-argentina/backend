@if($type === 'submit')
    <button type="submit" {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center gap-1.5 rounded-xl py-3 px-2 text-center transition '.$classes]) }}>
        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">{{ $slot }}</svg>
        <span class="text-[11px] font-semibold leading-tight">{{ $label }}</span>
    </button>
@elseif($type === 'disabled')
    <div aria-disabled="true" title="{{ $hint }}" {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center gap-1.5 rounded-xl py-3 px-2 text-center '.$classes]) }}>
        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">{{ $slot }}</svg>
        <span class="text-[11px] font-semibold leading-tight">{{ $label }}</span>
        @if($hint)
            <span class="text-[10px] leading-tight">{{ $hint }}</span>
        @endif
    </div>
@else
    <a href="{{ $href }}" {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center gap-1.5 rounded-xl py-3 px-2 text-center transition '.$classes]) }}>
        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">{{ $slot }}</svg>
        <span class="text-[11px] font-semibold leading-tight">{{ $label }}</span>
    </a>
@endif
