@props(['fields', 'withLocation' => false])

<div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
    <table class="w-full min-w-[640px] text-left text-sm">
        <thead class="bg-gray-50 text-xs uppercase tracking-wide text-gray-500 dark:bg-gray-800 dark:text-gray-400">
            <tr>
                <th class="px-4 py-2 font-medium">Nombre</th>
                @if ($withLocation)
                    <th class="px-4 py-2 font-medium">Dónde</th>
                @endif
                <th class="px-4 py-2 font-medium">Tipo</th>
                <th class="px-4 py-2 font-medium">Descripción</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
            @foreach ($fields as $field)
                <tr class="align-top">
                    <td class="whitespace-nowrap px-4 py-3">
                        <code class="font-mono text-gray-900 dark:text-white">{{ $field['name'] }}</code>
                        @if ($field['required'] ?? false)
                            <span class="ml-1 text-xs text-red-600 dark:text-red-400">requerido</span>
                        @endif
                    </td>
                    @if ($withLocation)
                        <td class="px-4 py-3 font-mono text-xs">{{ $field['in'] }}</td>
                    @endif
                    <td class="px-4 py-3 font-mono text-xs">{{ $field['type'] }}</td>
                    <td class="px-4 py-3">
                        {{ $field['label'] }}
                        @isset($field['values'])
                            <span class="mt-1 flex flex-wrap gap-2">
                                @foreach ($field['values'] as $value)
                                    <code class="font-mono text-xs text-gray-900 dark:text-white">{{ $value }}</code>
                                @endforeach
                            </span>
                        @endisset
                        @isset($field['notes'])
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $field['notes'] }}</p>
                        @endisset
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
