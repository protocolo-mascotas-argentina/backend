{{--
    Community votes on one pair. Who voted is shown, never which way; the
    totals stay hidden until the viewer votes, so the photos decide, not the
    crowd. The team's page passes $alwaysShowCounts.
--}}
<div class="flex flex-col gap-3 rounded-xl border border-base-300 p-4" data-votes="{{ $entry->id }}">
    @guest
        <a href="{{ route('login') }}" class="dui-link text-sm">Iniciá sesión para votar si es la misma mascota</a>
    @else
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h3 class="font-semibold">¿Es la misma mascota?</h3>
            @if ($tally->voters->isNotEmpty())
                <div class="flex items-center gap-2">
                    <div class="flex -space-x-2">
                        @foreach ($tally->voters as $voter)
                            <span class="rounded-full ring-2 ring-base-100">
                                <x-user-avatar :user="$voter" :size="28" :icon-only="true" />
                            </span>
                        @endforeach
                    </div>
                    <span class="text-xs text-base-content/60">
                        {{ trans_choice('{1} 1 persona ya votó|[2,*] :count personas ya votaron', $tally->total()) }}
                    </span>
                </div>
            @endif
        </div>

        @if ($tally->viewerIsOwner)
            <div class="flex flex-wrap items-center gap-3 text-sm">
                <span class="text-base-content/70">Es tu publicación: tu respuesta como familia vale más que un voto.</span>
                <a href="{{ route('review-lists.respond', [$entry->reviewList, $entry]) }}" class="dui-btn dui-btn-sm dui-btn-primary">Respondé como familia</a>
            </div>
        @else
            <div class="flex flex-wrap items-center gap-2">
                @if ($tally->viewerMayVote)
                    @foreach (['up' => 'Creo que es la misma', 'down' => 'Creo que son distintas'] as $direction => $label)
                        <form method="POST" action="{{ route('review-lists.vote', [$entry->reviewList, $entry]) }}" data-vote>
                            @csrf
                            <input type="hidden" name="direction" value="{{ $direction }}">
                            @if ($alwaysShowCounts ?? false)
                                <input type="hidden" name="always_show_counts" value="1">
                            @endif
                            <button type="submit" aria-pressed="{{ $tally->viewerVote === $direction ? 'true' : 'false' }}"
                                    class="dui-btn dui-btn-sm {{ $tally->viewerVote === $direction ? ($direction === 'up' ? 'dui-btn-success' : 'dui-btn-error') : 'dui-btn-outline' }}">
                                <span aria-hidden="true" class="{{ $tally->viewerVote === $direction ? '' : ($direction === 'up' ? 'text-success' : 'text-error') }}">{{ $direction === 'up' ? '▲' : '▼' }}</span>
                                {{ $label }}
                            </button>
                        </form>
                    @endforeach
                @endif

                @if ($tally->hasViewerVoted() || ! $tally->viewerMayVote || ($alwaysShowCounts ?? false))
                    <span class="text-sm text-base-content/70" aria-label="{{ trans_choice('{1} 1 cree que es la misma|[0,*] :count creen que es la misma', $tally->up) }}, {{ trans_choice('{1} 1 cree que son distintas|[0,*] :count creen que son distintas', $tally->down) }}">
                        <span aria-hidden="true" class="text-success">▲</span> {{ $tally->up }}
                        ·
                        <span aria-hidden="true" class="text-error">▼</span> {{ $tally->down }}
                    </span>
                @else
                    <span class="text-xs text-base-content/50">Votá para ver lo que opinan los demás.</span>
                @endif
            </div>
            @if ($tally->hasViewerVoted() && $tally->viewerMayVote)
                <p class="text-xs text-base-content/50">Tocá de nuevo tu voto para quitarlo.</p>
            @endif
        @endif
    @endguest
</div>
