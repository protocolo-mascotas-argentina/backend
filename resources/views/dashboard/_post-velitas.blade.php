@if($velitas->shouldShowCard())
    <div class="flex flex-wrap items-center justify-between gap-2 border-t border-base-300 px-4 py-3 sm:px-5">
        <span class="flex items-center gap-2 text-sm text-base-content/70">
            @if($velitas->shouldShowFlames())
                <x-velitas.flames :count="$velitas->litCount()" />
                {{ trans_choice('{1} 1 velita encendida|[2,*] :count velitas encendidas', $velitas->litCount(), ['count' => $velitas->litCount()]) }}
            @elseif($velitas->verdict !== \App\Enums\VelitaVerdict::Disabled)
                <span aria-hidden="true">🕯️</span>
                No hay velitas encendidas por {{ $velitas->petName() }}.
            @endif
        </span>

        @if($velitas->networkTotal > 0 && $velitas->isActive())
            <span class="flex items-center gap-1 text-xs text-base-content/60">
                <span aria-hidden="true">📱</span>
                {{ trans_choice('{1} Llegó en persona a 1 teléfono|[2,*] Llegó en persona a :count teléfonos', $velitas->networkTotal, ['count' => $velitas->networkTotal]) }}
            </span>
        @endif

        @if($velitas->canLight())
            <form method="POST" action="{{ route('pet.velitas.store', $velitas->post->petable_id) }}">
                @csrf
                <button type="submit" class="dui-btn dui-btn-sm gap-1 border-amber-400/70 bg-amber-50 text-amber-900 hover:border-amber-500 hover:bg-amber-100 dark:bg-amber-400/10 dark:text-amber-200">
                    <span aria-hidden="true">🕯️</span>
                    {{ $velitas->litCount() > 0 ? 'Sumar una velita' : 'Encender una velita' }}
                </button>
            </form>
        @elseif($velitas->nextLightAt)
            <span class="text-xs text-base-content/50">Podés sumar otra {{ $velitas->nextLightAt->diffForHumans() }}</span>
        @endif
    </div>
@endif
