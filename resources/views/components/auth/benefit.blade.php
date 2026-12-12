<li {{ $attributes->merge(['class' => 'flex items-start gap-2']) }}>
    <svg class="mt-0.5 h-4 w-4 flex-none text-primary" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/>
    </svg>
    <span>{{ $slot }}</span>
</li>
