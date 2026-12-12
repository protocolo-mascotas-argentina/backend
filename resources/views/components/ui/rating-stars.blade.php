@props(['rating' => 0, 'max' => 5])

<span {{ $attributes->merge(['class' => 'inline-flex whitespace-nowrap']) }}
      title="{{ $rating }} de {{ $max }}"
      aria-label="{{ $rating }} de {{ $max }}">
    @for ($star = 1; $star <= $max; $star++)
        <span @class(['text-warning' => $star <= $rating, 'text-base-content/20' => $star > $rating])
              aria-hidden="true">★</span>
    @endfor
</span>
