{{-- One walking person, feet at (x, y), facing right. The body bobs and sways with each step. --}}
<g transform="translate({{ $x }} {{ $y }}) scale({{ $scale ?? 1 }})" class="{{ $color }}">
    <g class="cw-bob" style="animation-delay: -{{ $delay ?? 0 }}s">
        <use href="#cw-walk" x="-22" y="-42" width="44" height="44" class="cw-stride" style="animation-delay: -{{ $delay ?? 0 }}s"/>
    </g>
</g>
