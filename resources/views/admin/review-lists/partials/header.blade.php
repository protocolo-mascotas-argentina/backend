<div class="flex flex-wrap items-start justify-between gap-3">
    <div class="flex flex-col gap-1">
        <p class="font-mono text-xs text-base-content/60">{{ $reviewList->reference() }}</p>
        <h1 class="text-2xl font-bold">{{ $reviewList->title }}</h1>
        <div class="flex flex-wrap items-center gap-2 text-sm text-base-content/70">
            <span class="dui-badge {{ $reviewList->statusBadgeClass() }}">{{ $reviewList->statusLabel() }}</span>
            <span>Vence el {{ $reviewList->expires_at->format('d/m/Y') }}</span>
            @if ($reviewList->focusPet)
                <span>· Para <a href="{{ route('pet.profile', $reviewList->focusPet) }}" class="dui-link">{{ $reviewList->focusPet->reference() }}</a></span>
            @endif
            <span>· Creada por {{ $reviewList->creator?->name ?? '—' }}</span>
        </div>
    </div>
    <div class="flex flex-wrap gap-2">
        @if ($reviewList->guest_view_enabled && $reviewList->isAlive())
            <a href="{{ $reviewList->guestUrl() }}" target="_blank" rel="noopener" class="dui-btn dui-btn-sm dui-btn-outline">Vista de invitado</a>
        @endif
        <form method="POST" action="{{ route('admin.review-lists.destroy', $reviewList) }}"
              x-data @submit.prevent="Swal.fire({ title: '¿Eliminar la lista?', text: 'Se borran sus pares y respuestas. Los votos ya registrados se conservan.', icon: 'warning', showCancelButton: true, confirmButtonText: 'Eliminar', cancelButtonText: 'Cancelar' }).then(r => r.isConfirmed && $el.submit())">
            @csrf
            @method('DELETE')
            <button type="submit" class="dui-btn dui-btn-sm dui-btn-ghost text-error">Eliminar</button>
        </form>
    </div>
</div>

@if ($reviewList->internal_note)
    <div class="dui-alert">
        <span class="text-sm"><strong>Nota interna:</strong> {{ $reviewList->internal_note }}</span>
    </div>
@endif
