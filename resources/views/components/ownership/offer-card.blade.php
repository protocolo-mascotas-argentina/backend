<section id="traspaso" class="post-card dui-card gap-3 border border-warning/40 bg-warning/10 p-4" data-ownership-offer>
    @if ($showFlash && session('ownership'))
        <p class="text-sm text-success">{{ session('ownership') }}</p>
    @endif
    @if ($showFlash && session('ownership_error'))
        <p class="text-sm text-error">{{ session('ownership_error') }}</p>
    @endif

    @if ($offer)
        <div class="flex flex-col gap-2 text-sm">
            <p class="font-semibold">Te ofrecen quedarte a cargo de este aviso</p>
            <p class="text-base-content/80">
                El equipo de Misión Mascota quiere pasar este aviso a tu cuenta. Si aceptás, vas a poder editarlo,
                responder los mensajes y seguir la búsqueda.
                @if ($keepsPreviousHolder)
                    Quien lo publicó sigue en la familia del aviso.
                @endif
            </p>
            <p class="text-xs text-base-content/60">La oferta vence el {{ $offer->expires_at->format('d/m/Y') }}.</p>
            <div class="flex flex-wrap gap-2">
                <form method="POST" action="{{ route('pet.ownership.accept', [$post->petable_id, $offer]) }}">
                    @csrf
                    <button type="submit" class="dui-btn dui-btn-warning dui-btn-sm">Aceptar</button>
                </form>
                <form method="POST" action="{{ route('pet.ownership.decline', [$post->petable_id, $offer]) }}">
                    @csrf
                    <button type="submit" class="dui-btn dui-btn-ghost dui-btn-sm">No, gracias</button>
                </form>
            </div>
        </div>
    @endif
</section>
