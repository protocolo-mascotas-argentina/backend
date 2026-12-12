{{-- Ranked cases from a señas search. Expects $rows from PetFeatureResultRows. --}}
@if ($rows === [])
    <x-dashboard.empty icon="search" title="Sin coincidencias" description="Ningún caso que pase los filtros comparte estas señas. Probá sacar la zona o las fechas." />
@else
    <ul class="flex flex-col divide-y divide-base-300">
        @foreach ($rows as $row)
            <li class="flex flex-col gap-3 py-3 sm:flex-row">
                <div class="h-20 w-20 shrink-0 overflow-hidden rounded-lg bg-base-200">
                    @if ($row['thumb'])
                        <img src="{{ $row['thumb'] }}" alt="Foto de {{ $row['name'] }}" class="h-full w-full object-cover" loading="lazy">
                    @endif
                </div>
                <div class="flex min-w-0 flex-1 flex-col gap-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="font-semibold">{{ $row['reference'] }} · {{ $row['name'] }}</span>
                        <span class="dui-badge dui-badge-sm dui-badge-outline">{{ $row['kind_label'] }}</span>
                        <span @class(['dui-badge dui-badge-sm', 'dui-badge-success' => $row['active'], 'dui-badge-ghost' => ! $row['active']])>{{ $row['status_label'] }}</span>
                        <span class="dui-badge dui-badge-sm dui-badge-primary">{{ $row['matched'] }} {{ $row['matched'] === 1 ? 'seña' : 'señas' }}</span>
                    </div>
                    <p class="text-xs text-base-content/60">{{ $row['zone'] }}@if ($row['date']) · {{ $row['date'] }}@endif</p>
                    <ul class="flex flex-col gap-1 text-sm">
                        @foreach ($row['pairs'] as $pair)
                            <li>
                                <span class="text-base-content/60">{{ $pair['asked'] }}</span>
                                <span aria-hidden="true">↔</span>
                                <span class="font-medium">{{ $pair['found'] }}</span>
                                <span class="text-xs text-base-content/50">({{ $pair['region'] }}@if ($pair['side']), {{ mb_strtolower($pair['side']) }}@endif · {{ $pair['similarity'] }}% · {{ $pair['status'] }})</span>
                            </li>
                        @endforeach
                    </ul>
                    <div class="flex flex-wrap gap-3 text-xs">
                        <a href="{{ $row['features_url'] }}" class="text-orange-600 hover:underline dark:text-orange-400">Ver señas</a>
                        <a href="{{ $row['profile_url'] }}" target="_blank" class="text-orange-600 hover:underline dark:text-orange-400">Ver ficha</a>
                    </div>
                </div>
            </li>
        @endforeach
    </ul>
@endif
