@props(['href' => null, 'color' => 'blue', 'icon', 'label', 'type' => 'link'])

@php
$colors = [
    'blue' => 'bg-blue-500 border-blue-800 hover:bg-blue-600 hover:text-blue-100 hover:border-blue-900',
    'orange' => 'bg-orange-500 border-orange-800 hover:bg-orange-600 hover:text-orange-100 hover:border-orange-900',
    'emerald' => 'bg-emerald-500 border-emerald-800 hover:bg-emerald-600 hover:text-emerald-100 hover:border-emerald-900',
    'pink' => 'bg-pink-500 border-pink-800 hover:bg-pink-600 hover:text-pink-100 hover:border-pink-900',
    'amber' => 'bg-amber-500 border-amber-800 hover:bg-amber-600 hover:text-amber-100 hover:border-amber-900',
];

$colorClass = $colors[$color] ?? $colors['blue'];
$baseClass = "w-full text-white font-bold py-2 px-4 border-b-4 rounded-lg inline-flex items-center justify-center space-x-3 h-20 transition-all duration-200 {$colorClass}";
@endphp

@if($type === 'button')
    <button type="submit" class="{{ $baseClass }}" {{ $attributes }}>
        <span class="uppercase text-xl">{{ $label }}</span>
        <svg class="h-8 w-8" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
            {!! $icon !!}
        </svg>
    </button>
@else
    <a href="{{ $href }}" class="{{ $baseClass }}" {{ $attributes }}>
        <span class="uppercase text-xl">{{ $label }}</span>
        <svg class="h-8 w-8" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
            {!! $icon !!}
        </svg>
    </a>
@endif
