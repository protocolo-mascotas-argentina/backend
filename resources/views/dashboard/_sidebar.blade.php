<aside class="flex min-h-full w-72 flex-col border-r border-base-300 bg-base-100">
    <div class="flex h-16 shrink-0 items-center gap-2 border-b border-base-300 px-4">
        <a href="{{ url('/') }}" class="flex items-center">
            <img src="{{ asset('/img/logo/misionmascota-logo-horizontal.png') }}" class="h-8" alt="Misión Mascota">
        </a>
    </div>

    <div class="px-4 py-4">
        <span class="dui-badge {{ $persona->accent() }} dui-badge-sm font-medium">{{ $persona->label() }}</span>
        <p class="mt-2 text-xs leading-snug text-base-content/60">{{ $persona->tagline() }}</p>
    </div>

    <nav class="flex-1 overflow-y-auto px-2 pb-4">
        @foreach ($sections as $section)
            <p class="px-3 pb-1 pt-3 text-xs font-semibold uppercase tracking-wider text-base-content/40">
                {{ $section['label'] }}
            </p>

            <ul class="dui-menu w-full gap-0.5 p-0">
                @foreach ($section['items'] as $item)
                    <li>
                        <a href="{{ $item['url'] }}"
                           @class([
                               'flex items-center gap-3 rounded-lg px-3 py-2 text-sm',
                               'dui-active font-medium' => request()->url() === $item['url'],
                           ])>
                            <x-dashboard.icon :name="$item['icon']" class="h-4 w-4" />
                            <span class="flex-1 truncate">{{ $item['label'] }}</span>
                            @isset($item['badge'])
                                <span class="dui-badge dui-badge-sm dui-badge-primary">{{ $item['badge'] }}</span>
                            @endisset
                        </a>
                    </li>
                @endforeach
            </ul>
        @endforeach
    </nav>
</aside>
