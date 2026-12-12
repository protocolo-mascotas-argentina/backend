<li @class([
    'flex flex-col gap-2 rounded-xl border p-3',
    'border-base-300' => $lead->hidden_at === null,
    'border-dashed border-error/50' => $lead->hidden_at !== null,
])>
    <div class="flex flex-wrap items-center gap-2">
        <span class="dui-badge dui-badge-sm dui-badge-outline">{{ $lead->platformLabel() }}</span>
        <span @class([
            'dui-badge dui-badge-sm',
            'dui-badge-warning' => $lead->certainty->value === 'muy_parecido',
            'dui-badge-ghost' => $lead->certainty->value !== 'muy_parecido',
        ])>{{ $lead->certainty->label() }}</span>
        @if($lead->family_verdict?->value === 'revisada')
            <span class="dui-badge dui-badge-sm dui-badge-success">{{ $lead->family_verdict->label() }}</span>
        @endif
        @if($lead->hidden_at !== null)
            <span class="dui-badge dui-badge-sm dui-badge-error">Oculta para la familia</span>
        @endif
        <span class="ms-auto text-xs text-base-content/60">{{ $lead->created_at->diffForHumans() }}</span>
    </div>

    <p class="text-xs text-base-content/70">Apareció en: {{ $evidence($lead) }}</p>

    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ $lead->url }}" target="_blank" rel="noopener noreferrer nofollow" class="dui-btn dui-btn-primary dui-btn-sm">
            Abrir en {{ $lead->platformLabel() }}
        </a>

        @if($canAnswer)
        <form method="POST" action="{{ route('pet.social-leads.answer', [$petId, $lead]) }}" class="flex flex-wrap gap-2">
            @csrf
            @if($lead->family_verdict === null)
                <button type="submit" name="verdict" value="revisada" class="dui-btn dui-btn-outline dui-btn-sm">Ya la revisé</button>
                <button type="submit" name="verdict" value="no_es" class="dui-btn dui-btn-ghost dui-btn-sm">No es</button>
            @else
                <button type="submit" name="verdict" value="" class="dui-btn dui-btn-ghost dui-btn-sm">Volver a revisar</button>
            @endif
        </form>
        @endif

        @if($canHide)
            <form method="POST" action="{{ route('pet.social-leads.hide', [$petId, $lead]) }}" class="ms-auto">
                @csrf
                <input type="hidden" name="hidden" value="{{ $lead->hidden_at === null ? 1 : 0 }}">
                <button type="submit" class="dui-btn dui-btn-ghost dui-btn-xs">
                    {{ $lead->hidden_at === null ? 'Ocultar (equipo)' : 'Mostrar a la familia' }}
                </button>
            </form>
        @endif
    </div>
</li>
