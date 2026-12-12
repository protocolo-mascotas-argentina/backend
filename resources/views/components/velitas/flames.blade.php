@props([
    'count' => 0,
    'heights' => [],
    'size' => 'sm',
    'max' => 3,
    'ignite' => false,
])

@if($count > 0)
    @if($size === 'lg')
        <span {{ $attributes->merge(['class' => 'inline-flex items-end gap-3']) }} role="img" aria-label="{{ trans_choice('{1} 1 velita encendida|[2,*] :count velitas encendidas', $count, ['count' => $count]) }}">
            @foreach(array_slice($heights, 0, $max) as $height)
                <span @class(['mm-velita mm-velita--lg', 'mm-velita--ignite' => $ignite && $loop->last]) style="--mm-left: {{ $height / 100 }}; --mm-delay: -{{ $loop->index * 0.7 }}s">
                    <span class="mm-velita__flame"></span>
                    <span class="mm-velita__wax"></span>
                </span>
            @endforeach
            @if($count > $max)
                <span class="pb-1 text-sm font-semibold text-base-content/60">+{{ $count - $max }}</span>
            @endif
        </span>
    @else
        <span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 rounded-full bg-black/55 px-1.5 py-1 leading-none']) }} role="img" aria-label="{{ trans_choice('{1} 1 velita encendida|[2,*] :count velitas encendidas', $count, ['count' => $count]) }}">
            @for($i = 0; $i < min($count, $max); $i++)
                <span class="mm-velita" style="--mm-delay: -{{ $i * 0.9 }}s"><span class="mm-velita__flame"></span></span>
            @endfor
            @if($count > $max)
                <span class="text-[10px] font-bold text-white/90">+{{ $count - $max }}</span>
            @endif
        </span>
    @endif
@endif
