<p {{ $attributes->merge(['class' => 'flex items-center gap-1.5 text-xs text-base-content/70']) }} data-sighting-credit="{{ $reporter->id }}">
    <x-user-avatar :user="$reporter" :size="20" :icon-only="true" />
    <span>Visto por <span class="font-semibold text-base-content">{{ '@'.$reporter->username }}</span></span>
</p>
