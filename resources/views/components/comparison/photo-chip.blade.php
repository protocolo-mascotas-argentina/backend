@props(['score' => null])

{{-- How alike the two posts' photos look, by image embeddings. Never shows the matched media itself. --}}
@if ($score !== null)
    <span {{ $attributes->merge(['class' => 'dui-badge dui-badge-info gap-1 font-semibold']) }}
          title="Parecido entre las fotos de las dos publicaciones">
        📸 fotos {{ (int) round($score * 100) }}%
    </span>
@endif
