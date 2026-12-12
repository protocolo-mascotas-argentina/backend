@props(['url', 'title', 'color' => 'indigo'])

{{-- Safelist Tailwind gradient colors --}}
{{-- from-red-500 to-red-600 dark:from-red-600 dark:to-red-700 --}}
{{-- from-green-500 to-green-600 dark:from-green-600 dark:to-green-700 --}}
{{-- from-emerald-500 to-emerald-600 dark:from-emerald-600 dark:to-emerald-700 --}}
{{-- from-amber-500 to-amber-600 dark:from-amber-600 dark:to-amber-700 --}}
{{-- from-blue-500 to-blue-600 dark:from-blue-600 dark:to-blue-700 --}}
{{-- from-pink-500 to-pink-600 dark:from-pink-600 dark:to-pink-700 --}}
{{-- from-indigo-500 to-indigo-600 dark:from-indigo-600 dark:to-indigo-700 --}}
{{-- from-violet-500 to-violet-600 dark:from-violet-600 dark:to-violet-700 --}}
{{-- from-orange-500 to-orange-600 dark:from-orange-600 dark:to-orange-700 --}}
{{-- from-yellow-500 to-yellow-600 dark:from-yellow-600 dark:to-yellow-700 --}}
{{-- from-gray-500 to-gray-600 dark:from-gray-600 dark:to-gray-700 --}}
{{-- group-hover:text-red-600 group-hover:text-green-600 group-hover:text-emerald-600 --}}
{{-- group-hover:text-amber-600 group-hover:text-blue-600 group-hover:text-pink-600 --}}
{{-- group-hover:text-indigo-600 group-hover:text-violet-600 group-hover:text-orange-600 --}}
{{-- group-hover:text-yellow-600 group-hover:text-gray-600 --}}

<a href="{{ $url }}"
    {{ $attributes->merge(['class' => 'dui-card group h-full bg-base-100 shadow-lg ring-1 ring-base-content/10 transition duration-300 hover:-translate-y-1 hover:shadow-2xl focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary']) }}>
    <figure
        class="aspect-[16/9] bg-gradient-to-br from-{{ $color }}-500 to-{{ $color }}-600 sm:aspect-[2/1] lg:aspect-[3/2]">
        <div class="text-white transition-transform duration-300 group-hover:scale-110">
            @isset($icon)
                {!! $icon !!}
            @else
                <svg class="h-16 w-16" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                </svg>
            @endisset
        </div>
    </figure>
    <div class="dui-card-body gap-2 p-5">
        <h3 class="dui-card-title text-lg leading-6 transition-colors duration-300 group-hover:text-{{ $color }}-600">
            {{ $title }}
        </h3>
        <p class="line-clamp-2 text-sm leading-6 text-base-content/70">{{ $slot }}</p>
    </div>
</a>
