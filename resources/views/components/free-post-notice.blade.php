@props(['type' => 'lost'])

{{-- Publishing is free; say so before the form starts. --}}
<div {{ $attributes->merge(['class' => 'flex items-start gap-2 rounded-lg bg-green-50 px-4 py-3 text-left text-sm leading-6 text-green-900 dark:bg-green-900/20 dark:text-green-200']) }}>
    <svg class="mt-0.5 h-5 w-5 flex-none text-green-600 dark:text-green-400" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
    </svg>

    <span>
        <strong>Publicar es sin cargo.</strong>

        @if($type === 'found')
            Reportar una mascota encontrada nunca tiene costo.
        @elseif($type === 'seen')
            Reportar un avistaje nunca tiene costo.
        @else
            Con tu cuenta publicás tu caso sin pagar (una publicación por cuenta).
        @endif
    </span>
</div>
