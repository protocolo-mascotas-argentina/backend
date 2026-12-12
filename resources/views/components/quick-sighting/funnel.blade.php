@props(['funnel'])

<x-dashboard.panel title="Embudo del seguimiento" subtitle="Avistajes de los últimos 30 días que llegaron a cada paso.">
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:grid-cols-7">
        @foreach($funnel as $step)
            <div class="flex flex-col gap-1">
                <p class="text-2xl font-bold">{{ number_format($step['count'], 0, ',', '.') }}</p>
                <p class="text-xs text-gray-500 dark:text-gray-400">{{ $step['label'] }}</p>
            </div>
        @endforeach
    </div>
</x-dashboard.panel>
