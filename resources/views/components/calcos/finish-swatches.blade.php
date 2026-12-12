<div {{ $attributes->merge(['class' => 'grid gap-6 sm:grid-cols-3']) }}>
    @foreach($groups as $group)
        <div>
            <p class="font-mono text-[11px] uppercase tracking-wider text-gray-500 dark:text-gray-400">{{ $group['title'] }}</p>
            <ul class="mt-3 flex flex-col gap-2">
                @foreach($group['options'] as $option)
                    <li @class([
                        'flex items-center gap-3 rounded-xl border p-2 text-sm transition',
                        'border-sky-500 bg-sky-50 font-semibold text-sky-900 dark:border-sky-400 dark:bg-sky-950/40 dark:text-sky-100' => $option['selected'],
                        'border-gray-200 text-gray-400 dark:border-gray-700 dark:text-gray-500' => ! $option['selected'],
                    ])>
                        <span @class(['h-9 w-9 shrink-0 rounded-lg ring-1 ring-gray-300 dark:ring-gray-600', $option['texture'], 'opacity-40' => ! $option['selected']]) aria-hidden="true"></span>
                        <span class="flex-1">{{ $option['label'] }}</span>
                        @if($option['selected'])
                            <span class="rounded-full bg-sky-600 px-2 py-0.5 font-mono text-[10px] uppercase tracking-wider text-white">Especificado</span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    @endforeach
</div>
