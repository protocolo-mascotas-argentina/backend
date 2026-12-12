<div {{ $attributes->merge(['class' => 'flex items-center -space-x-2']) }} data-avatar-stack>
    {{ $before ?? '' }}
    @foreach ($faces as $face)
        <span class="rounded-full ring-2 ring-base-100" data-face="{{ $face->id }}">
            <x-user-avatar :user="$face" :size="$size" :icon-only="true" :mask-private="$maskPrivate" />
        </span>
    @endforeach
    @if ($remaining() > 0)
        <span class="flex items-center justify-center rounded-full bg-base-200 text-xs font-semibold text-base-content/70 ring-2 ring-base-100"
              style="width: {{ $size }}px; height: {{ $size }}px;"
              aria-label="{{ trans_choice('{1} y 1 persona más|[2,*] y :count personas más', $remaining()) }}">
            +{{ $remaining() > 99 ? '99' : $remaining() }}
        </span>
    @endif
</div>
