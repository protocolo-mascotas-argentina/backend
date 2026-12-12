<section class="flex flex-col gap-10" id="comparacion">
    <div class="flex flex-col gap-4">
        <h2 class="text-xl font-semibold text-gray-900 dark:text-white">Anexo: {{ $comparison['title'] }}</h2>
        <p class="text-sm">Motor <code class="font-mono text-gray-900 dark:text-white">{{ $comparison['engine'] }}</code></p>
        @foreach ($comparison['intro'] as $paragraph)
            <p class="leading-relaxed">{{ $paragraph }}</p>
        @endforeach
    </div>

    @foreach ($comparison['sections'] as $section)
        <div class="flex flex-col gap-4" id="comparacion-{{ $section['key'] }}">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white">{{ $section['title'] }}</h3>

            @foreach ($section['blocks'] as $block)
                @switch($block['type'])
                    @case('p')
                        <p class="leading-relaxed">{{ $block['text'] }}</p>
                        @break

                    @case('heading')
                        <h4 class="pt-2 text-sm font-semibold uppercase tracking-wide text-gray-500 dark:text-gray-400">{{ $block['text'] }}</h4>
                        @break

                    @case('list')
                        <ul class="flex list-disc flex-col gap-2 pl-5">
                            @foreach ($block['items'] as $item)
                                <li class="leading-relaxed">{{ $item }}</li>
                            @endforeach
                        </ul>
                        @break

                    @case('formula')
                        <pre class="overflow-x-auto rounded-lg bg-gray-50 px-4 py-3 font-mono text-sm text-gray-900 dark:bg-gray-800 dark:text-gray-100">{{ $block['text'] }}</pre>
                        @break

                    @case('criteria')
                        <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
                            <table class="w-full min-w-[720px] text-left text-sm">
                                <thead class="bg-gray-50 text-xs uppercase tracking-wide text-gray-500 dark:bg-gray-800 dark:text-gray-400">
                                    <tr>
                                        <th class="px-4 py-2 font-medium">Criterio</th>
                                        <th class="px-4 py-2 font-medium">Peso</th>
                                        <th class="px-4 py-2 font-medium">Campos</th>
                                        <th class="px-4 py-2 font-medium">Regla</th>
                                        <th class="px-4 py-2 font-medium">Falta de un lado</th>
                                        <th class="px-4 py-2 font-medium">En Intercambio</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                    @foreach ($comparison['criteria'] as $criterion)
                                        <tr class="align-top">
                                            <td class="whitespace-nowrap px-4 py-3"><code class="font-mono text-xs text-gray-900 dark:text-white">{{ $criterion['key'] }}</code></td>
                                            <td class="px-4 py-3 font-mono">{{ $criterion['weight'] }}</td>
                                            <td class="px-4 py-3 font-mono text-xs">{{ implode(', ', $criterion['fields']) }}</td>
                                            <td class="px-4 py-3">{{ $criterion['rule'] }}</td>
                                            <td class="px-4 py-3">{{ $criterion['one_missing'] }}</td>
                                            <td class="px-4 py-3">{{ $criterion['exchange'] ? 'Sí' : 'No' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        @break

                    @case('constants')
                        <dl class="divide-y divide-gray-200 text-sm dark:divide-gray-700">
                            @foreach ($comparison['constants'] as $constant)
                                <div class="grid gap-1 py-3 sm:grid-cols-4 sm:gap-4">
                                    <dt class="text-gray-900 dark:text-white">{{ $constant['name'] }}</dt>
                                    <dd class="font-mono sm:col-span-1">{{ $constant['value'] }}</dd>
                                    <dd class="sm:col-span-2">{{ $constant['text'] }}</dd>
                                </div>
                            @endforeach
                        </dl>
                        @break

                    @case('parameters')
                        <dl class="divide-y divide-gray-200 text-sm dark:divide-gray-700">
                            @foreach ($comparison['parameters'] as $parameter)
                                <div class="grid gap-1 py-3 sm:grid-cols-4 sm:gap-4">
                                    <dt class="text-gray-900 dark:text-white"><span class="font-mono">{{ $parameter['name'] }}</span> · {{ $parameter['label'] }}</dt>
                                    <dd class="font-mono">{{ $parameter['default'] }}</dd>
                                    <dd class="sm:col-span-2">{{ $parameter['text'] }}</dd>
                                </div>
                            @endforeach
                        </dl>
                        @break

                    @case('vectors')
                        <div class="flex flex-col gap-8">
                            @foreach ($comparison['vectors'] as $vector)
                                <div class="flex flex-col gap-3" id="vector-{{ $vector['key'] }}">
                                    <h4 class="font-semibold text-gray-900 dark:text-white">{{ $vector['title'] }} <code class="ml-1 font-mono text-xs font-normal text-gray-500 dark:text-gray-400">{{ $vector['key'] }}</code></h4>
                                    <p class="text-sm leading-relaxed">{{ $vector['text'] }} Momento: <span class="font-mono">{{ $vector['at'] }}</span>.</p>
                                    <x-developers.json-example :value="['left' => $vector['left'], 'right' => $vector['right']]" />
                                    <x-developers.json-example :value="$vector['expected']" />
                                </div>
                            @endforeach
                        </div>
                        @break
                @endswitch
            @endforeach
        </div>
    @endforeach
</section>
