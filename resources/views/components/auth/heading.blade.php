@props(['title'])

<div {{ $attributes->merge(['class' => 'mb-5 text-center']) }}>
    <h1 class="text-xl font-bold sm:text-2xl tracking-tight text-base-content">{{ $title }}</h1>

    @if ($slot->isNotEmpty())
        <p class="mt-1 text-sm leading-6 text-base-content/70">{{ $slot }}</p>
    @endif
</div>
