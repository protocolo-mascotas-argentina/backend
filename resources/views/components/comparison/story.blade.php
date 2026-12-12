@props(['label', 'tone', 'story', 'description' => null])

{{-- Lo que contó cada familia. Tres líneas alcanzan para decidir si vale la pena
     leer el resto; "Leer más" sólo aparece si el texto quedó cortado. Se mide
     sacando el recorte un instante: con line-clamp, scrollHeight no cuenta lo
     oculto. --}}
<div x-data="{
        open: false,
        clamped: false,
        measure() {
            const text = this.$refs.text;
            const clampedHeight = text.clientHeight;

            text.classList.add('line-clamp-none');
            this.clamped = text.clientHeight > clampedHeight;
            text.classList.remove('line-clamp-none');
        },
     }"
     x-init="$nextTick(() => measure())">
    <h2 class="text-xs font-bold uppercase tracking-wide text-{{ $tone }}">{{ $label }}</h2>
    <p x-ref="text" class="mt-1 line-clamp-3 text-sm text-base-content/80" :class="open ? 'line-clamp-none' : ''">
        {{ $story }}
        @if ($description)
            <br>{{ $description }}
        @endif
    </p>
    <button type="button" class="dui-link mt-1 text-sm" x-show="clamped && !open" x-cloak @click="open = true">
        Leer más
    </button>
</div>
