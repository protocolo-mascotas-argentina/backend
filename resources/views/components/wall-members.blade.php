<a href="{{ route('community.index') }}"
   {{ $attributes->merge(['class' => 'inline-flex items-center gap-2 text-sm text-base-content/70 transition-colors hover:text-base-content']) }}
   data-members-count="{{ $count }}">
    @if(count($faces) > 0)
        <span class="flex -space-x-2">
            @foreach($faces as $face)
                <img src="{{ $face['avatar'] }}"
                     alt="{{ $face['username'] !== '' ? '@'.$face['username'] : 'Miembro' }}"
                     width="24"
                     height="24"
                     loading="lazy"
                     class="h-6 w-6 rounded-full bg-base-200 object-cover ring-2 ring-base-100">
            @endforeach
        </span>
    @endif
    <span><span class="font-semibold text-base-content">{{ $label() }}</span> miembros</span>
</a>
