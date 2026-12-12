<article class="dui-card border border-base-300 bg-base-100 shadow-sm">
    <div class="flex flex-col gap-3 p-4">
        <div class="flex items-start gap-3">
            <img src="{{ $post->getThumbnailURL() }}" alt="" loading="lazy" class="h-14 w-14 shrink-0 rounded-lg object-cover">
            <div class="min-w-0 flex-1">
                <h2 class="truncate font-semibold leading-tight">{{ $post->pet_name ?: '—' }}</h2>
                <p class="mt-0.5 text-xs text-base-content/60">
                    <span class="font-mono">{{ $post->petable->reference() }}</span>
                    · {{ $speciesLabels[$post->petable->species] ?? '—' }}
                </p>
            </div>
            @if ($statuses->has($post->status))
                <span class="dui-badge dui-badge-sm shrink-0 {{ $statuses[$post->status]->badgeClass() }}">{{ $statuses[$post->status]->label() }}</span>
            @endif
        </div>

        <div class="flex flex-wrap items-baseline gap-x-3 gap-y-1">
            <span class="text-lg font-extrabold tracking-tight">{{ $post->rewardDisplayAmount() ?? 'Sin monto' }}</span>
            @if ($currentTab === 'found' && $post->reward_type)
                <span class="text-xs text-base-content/70">{{ $post->reward_type->label() }}</span>
            @endif
        </div>

        @if ($post->reward_text)
            <p class="whitespace-pre-line rounded-lg bg-base-200/60 p-2 text-sm text-base-content/80">{{ $post->reward_text }}</p>
        @endif

        <dl class="flex flex-col gap-1 text-xs text-base-content/70">
            <div class="flex gap-2">
                <dt class="w-20 shrink-0 text-base-content/50">Zona</dt>
                <dd>{{ $post->location ? $post->location->city.', '.$post->location->state : '—' }}</dd>
            </div>
            <div class="flex gap-2">
                <dt class="w-20 shrink-0 text-base-content/50">{{ $currentTab === 'found' ? 'Encontrado' : 'Perdido' }}</dt>
                <dd>{{ $post->occurredAt()?->format('d/m/Y') ?? '—' }}</dd>
            </div>
            @if ($currentTab === 'lost')
                <div class="flex gap-2">
                    <dt class="w-20 shrink-0 text-base-content/50">Activada</dt>
                    <dd>{{ $enabledAt[$post->id]?->format('d/m/Y') ?? '—' }}</dd>
                </div>
            @endif
        </dl>

        <a href="{{ route('pet.profile', $post->petable) }}" target="_blank"
           class="dui-btn dui-btn-sm dui-btn-primary dui-btn-block">Ver caso</a>
    </div>
</article>
