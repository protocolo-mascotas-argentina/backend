@if($profileUrl())
<a href="{{ $profileUrl() }}" target="_blank"
   class="inline-flex items-center gap-2 hover:underline text-sm {{ $iconOnly ? 'flex-shrink-0' : '' }}"
   title="{{ $displayName() }}">
@else
<span class="inline-flex items-center gap-2 text-sm {{ $iconOnly ? 'flex-shrink-0' : '' }}"
      title="{{ $displayName() }}">
@endif
    <img src="{{ $avatarUrl() }}"
         alt="Avatar de {{ $displayName() }}"
         class="rounded-full object-cover"
         style="width: {{ $size }}px; height: {{ $size }}px;">
    @unless($iconOnly)
        <span>{{ $displayName() }}</span>
    @endunless
@if($profileUrl())
</a>
@else
</span>
@endif
