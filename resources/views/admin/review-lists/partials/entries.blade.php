<x-dashboard.panel id="pares" class="scroll-mt-16" title="Pares" :subtitle="count($cards).' en la lista'">
    <div class="flex flex-col divide-y divide-base-300">
        @forelse ($cards as $card)
            <div class="flex flex-col gap-3 py-3 sm:flex-row sm:items-center">
                @if ($card->pictureUrl)
                    <img src="{{ $card->pictureUrl }}" alt="{{ $card->reference }}" class="h-24 w-24 shrink-0 rounded-lg object-cover" loading="lazy">
                @endif
                <div class="flex min-w-0 flex-1 flex-col gap-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <a href="{{ $card->entry->isSighting() ? route('pet.sightseeings.show', $card->entry->pairable_id) : route('pet.matches.show', $card->entry->pairable_id) }}"
                           target="_blank" class="dui-link font-mono text-sm font-semibold">{{ $card->reference }}</a>
                        <span class="dui-badge dui-badge-ghost dui-badge-sm">{{ $card->kindLabel }}</span>
                        @if ($card->entry->snapshot_match)
                            <span class="dui-badge dui-badge-ghost dui-badge-sm">{{ $card->entry->snapshot_match }}%</span>
                        @endif
                        @if ($card->seenAgo())
                            <span class="dui-badge dui-badge-error dui-badge-sm">vista {{ $card->seenAgo() }}</span>
                        @endif
                        @if (! $card->isOpen)
                            <span class="dui-badge dui-badge-neutral dui-badge-sm">{{ $card->closedLabel }}</span>
                        @endif
                        @if ($card->ownerDismissed)
                            <span class="dui-badge dui-badge-error dui-badge-sm">descartada por la familia</span>
                        @endif
                    </div>
                    <div class="text-sm text-base-content/70">
                        {{ $card->lost->reference }} {{ $card->lost->name }} ↔ {{ $card->counterpart->side }} {{ $card->counterpart->reference }} {{ $card->counterpart->name }}
                    </div>
                    @if ($card->entry->note)
                        <div class="text-xs text-base-content/60">“{{ $card->entry->note }}”</div>
                    @endif
                    @include('review-lists._votes', ['entry' => $card->entry, 'tally' => $tallies[$card->entry->id], 'alwaysShowCounts' => true])
                    <div class="flex flex-wrap gap-1">
                        @foreach ($responses->get($card->entry->id, collect()) as $response)
                            <span class="dui-badge dui-badge-sm {{ $response->decision->badgeClass() }}" title="{{ $response->note }}">
                                {{ $response->recipient->displayName() }} ({{ $response->recipient->sideLabel() }}): {{ $response->decision->label() }}
                            </span>
                        @endforeach
                    </div>
                </div>
                <form method="POST" action="{{ route('admin.review-lists.entries.destroy', [$reviewList, $card->entry]) }}" data-ajax>
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="dui-btn dui-btn-xs dui-btn-ghost">Quitar</button>
                </form>
            </div>
        @empty
            <x-dashboard.empty title="Todavía no hay pares" description="Pegá referencias abajo o usá «Agregar a lista» desde una similitud." />
        @endforelse
    </div>
</x-dashboard.panel>
