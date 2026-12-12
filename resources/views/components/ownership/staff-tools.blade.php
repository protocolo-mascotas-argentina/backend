<section id="traspaso-equipo" data-nav="Traspaso" class="post-card dui-card gap-4 border border-base-300 bg-base-100 p-4" data-ownership-staff-tools>
    <x-pet.v2.heading
        title="Traspasar el aviso"
        subtitle="Pasale este aviso a otra cuenta. Solo lo ve el equipo.">
        <x-slot:icon>
            <svg class="h-5 w-5 shrink-0 text-base-content/70" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21 3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5" /></svg>
        </x-slot:icon>
    </x-pet.v2.heading>

    @if (session('ownership'))
        <p class="text-sm text-success">{{ session('ownership') }}</p>
    @endif
    @if (session('ownership_error'))
        <p class="text-sm text-error">{{ session('ownership_error') }}</p>
    @endif

    <p class="text-sm text-base-content/70">
        Hoy está a cargo de <strong>{{ $post->user?->name ?? 'nadie' }}</strong>{{ $post->user ? ' (#'.$post->user->id.')' : '' }}.
        Las calcos y el formulario original quedan con quien los hizo; las credenciales y los mensajes pasan a la cuenta nueva.
    </p>

    @if ($pending)
        <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-warning/40 bg-warning/10 p-3 text-sm">
            <span>
                Oferta a <strong>{{ $pending->toUser->name }}</strong> (#{{ $pending->to_user_id }}) esperando respuesta · vence {{ $pending->expires_at->format('d/m/Y') }}
            </span>
            <form method="POST" action="{{ route('pet.ownership.cancel', [$post->petable_id, $pending]) }}">
                @csrf
                @method('DELETE')
                <button type="submit" class="dui-btn dui-btn-ghost dui-btn-xs text-error">Retirar oferta</button>
            </form>
        </div>
    @endif

    <form method="POST" action="{{ route('pet.ownership.store', $post->petable_id) }}" class="flex flex-col gap-3">
        @csrf
        <label class="flex flex-col gap-1 text-sm">
            <span class="font-medium">Cuenta que recibe el aviso</span>
            <input type="text" name="recipient" value="{{ old('recipient') }}" required maxlength="190" placeholder="Email exacto o número de cuenta" class="dui-input dui-input-bordered dui-input-sm w-full">
            @error('recipient')<span class="text-xs text-error">{{ $message }}</span>@enderror
        </label>

        <label class="flex flex-col gap-1 text-sm">
            <span class="font-medium">Motivo</span>
            <textarea name="reason" required minlength="5" maxlength="1000" rows="2" placeholder="Ej.: lo publicó una voluntaria por la familia, que ya tiene cuenta." class="dui-textarea dui-textarea-bordered dui-textarea-sm w-full">{{ old('reason') }}</textarea>
            @error('reason')<span class="text-xs text-error">{{ $message }}</span>@enderror
        </label>

        <div class="flex flex-col gap-2 text-sm">
            @if ($hasFamily() && $post->user)
                <label class="flex items-start gap-2">
                    <input type="hidden" name="keep_previous_holder" value="0">
                    <input type="checkbox" name="keep_previous_holder" value="1" class="dui-checkbox dui-checkbox-sm mt-0.5" @checked(old('keep_previous_holder', '1') === '1')>
                    <span>{{ $post->user->name }} sigue en la familia del aviso como co-gestor</span>
                </label>
            @endif
            <label class="flex items-start gap-2">
                <input type="checkbox" name="use_recipient_contact" value="1" class="dui-checkbox dui-checkbox-sm mt-0.5" @checked(old('use_recipient_contact'))>
                <span>Usar los datos de contacto de la cuenta nueva</span>
            </label>
            @if ($isLostPost())
                <label class="flex items-start gap-2">
                    <input type="checkbox" name="ignore_lost_post_limit" value="1" class="dui-checkbox dui-checkbox-sm mt-0.5" @checked(old('ignore_lost_post_limit'))>
                    <span>Ignorar el límite de un aviso de perdido por cuenta</span>
                </label>
            @endif
            <label class="flex items-start gap-2">
                <input type="checkbox" name="transfer_now" value="1" class="dui-checkbox dui-checkbox-sm mt-0.5" @checked(old('transfer_now'))>
                <span>Traspasar ya, sin esperar que acepte (por ejemplo, la misma persona con una cuenta nueva)</span>
            </label>
        </div>

        <div>
            <button type="submit" class="dui-btn dui-btn-secondary dui-btn-sm">Traspasar</button>
        </div>
    </form>

    @if ($history->isNotEmpty())
        <div class="flex flex-col gap-2">
            <p class="text-xs font-semibold uppercase tracking-wide text-base-content/50">Historial</p>
            @foreach ($history as $offer)
                <div class="rounded-xl border border-base-300 bg-base-200/40 p-3 text-sm" data-ownership-history="{{ $offer->id }}">
                    <span class="dui-badge dui-badge-sm">{{ $offer->statusLabel() }}</span>
                    <span class="text-base-content/70">
                        {{ $offer->created_at->format('d/m/Y H:i') }} ·
                        de {{ $offer->fromUser?->name ?? 'nadie' }} a {{ $offer->toUser->name }}
                        @if ($offer->offeredBy)
                            · por {{ $offer->offeredBy->name }}
                        @endif
                    </span>
                    <p class="mt-1 text-base-content/80">“{{ $offer->reason }}”</p>
                </div>
            @endforeach
        </div>
    @endif
</section>
