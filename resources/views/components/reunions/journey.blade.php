@props(['card'])

{{-- The road home, as a tiny timeline that always ends at the front door. --}}
<dl class="rw-journey">
    @if ($card->reportDelayText())
        <div class="rw-step">
            <dt>Aviso publicado</dt>
            <dd>{{ $card->reportDelayText() }}</dd>
        </div>
    @endif
    @if ($card->lostForText())
        <div class="rw-step">
            <dt>Separados durante</dt>
            <dd>{{ $card->lostForText() }}</dd>
        </div>
    @endif
    @if ($card->fosterText())
        <div class="rw-step">
            <dt>En tránsito</dt>
            <dd>{{ $card->fosterText() }}</dd>
        </div>
    @endif
    <div class="rw-step is-home">
        <dt>En casa</dt>
        <dd aria-hidden="true">🏠</dd>
    </div>
</dl>
