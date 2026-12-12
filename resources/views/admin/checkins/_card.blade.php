<article class="dui-card border border-base-300 bg-base-100 shadow-sm">
    <div class="flex flex-col gap-3 p-4">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <h2 class="truncate font-semibold leading-tight">
                    {{ $checkin->post?->pet_name ?? $checkin->pet?->name ?? '—' }}
                </h2>
                <p class="mt-0.5 text-xs text-base-content/60">
                    {{ $checkin->postTypeLabel() }}
                    @if ($checkin->pet)
                        · <span class="font-mono">{{ $checkin->pet->reference() }}</span>
                    @endif
                </p>
            </div>

            @if ($checkin->isAnswered())
                <span class="dui-badge dui-badge-sm shrink-0 {{ $checkin->answer->badgeClass() }}">{{ $checkin->answer->label() }}</span>
            @else
                <span class="dui-badge dui-badge-sm shrink-0 {{ $checkin->statusBadgeClass() }}">{{ $checkin->statusLabel() }}</span>
            @endif
        </div>

        @if ($checkin->note)
            <p class="rounded-lg bg-base-200/60 p-2 text-sm text-base-content/80">“{{ $checkin->note }}”</p>
        @endif

        <dl class="flex flex-col gap-1 text-xs text-base-content/70">
            <div class="flex gap-2">
                <dt class="w-20 shrink-0 text-base-content/50">Contacto</dt>
                <dd class="min-w-0 break-all">
                    {{ $checkin->name ? $checkin->name.' · ' : '' }}{{ $checkin->email }}
                </dd>
            </div>
            <div class="flex gap-2">
                <dt class="w-20 shrink-0 text-base-content/50">Enviado</dt>
                <dd>
                    {{ $checkin->sent_at?->format('d/m/Y H:i') ?? '—' }}
                    @if ($checkin->sentBy)
                        <span class="text-base-content/50">por {{ $checkin->sentBy->name }}</span>
                    @endif
                </dd>
            </div>
            @if ($checkin->isAnswered())
                <div class="flex gap-2">
                    <dt class="w-20 shrink-0 text-base-content/50">Respondió</dt>
                    <dd>{{ $checkin->responded_at->format('d/m/Y H:i') }}</dd>
                </div>
            @elseif ($checkin->opened_at)
                <div class="flex gap-2">
                    <dt class="w-20 shrink-0 text-base-content/50">Abrió</dt>
                    <dd>{{ $checkin->opened_at->format('d/m/Y') }}</dd>
                </div>
            @endif
        </dl>

        @if ($checkin->pet)
            <a href="{{ route('pet.profile', $checkin->pet) }}#chequeo-estado" target="_blank"
               class="dui-btn dui-btn-sm dui-btn-primary dui-btn-block">Ver caso</a>
        @endif
    </div>
</article>
