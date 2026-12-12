<p class="mt-5 mb-2 text-[11px] font-semibold uppercase tracking-wide text-base-content/50">Familia</p>
<div class="rounded-xl border border-base-300 p-3" id="familia" data-family-panel>
    @if (session('family'))
        <p class="mb-2 text-sm text-success">{{ session('family') }}</p>
    @endif
    @if (session('family_error'))
        <p class="mb-2 text-sm text-error">{{ session('family_error') }}</p>
    @endif

    @if (session('family_link'))
        <div class="mb-3 rounded-lg border border-success/40 bg-success/10 p-3 text-sm" data-family-link>
            <p class="font-medium">Link para sumarse (sirve una sola vez):</p>
            <input type="text" readonly value="{{ session('family_link') }}" class="dui-input dui-input-bordered dui-input-sm mt-2 w-full" data-select-on-click>
            <a href="{{ $whatsAppUrl }}" target="_blank" rel="noopener" class="dui-btn dui-btn-success dui-btn-sm mt-2">Compartir por WhatsApp</a>
        </div>
    @endif

    <p class="text-sm text-base-content/70">
        @if ($isHolder)
            Sumá a quienes te ayudan a buscar: van a poder editar el aviso, subir fotos y responder los mensajes. El aviso sigue a tu nombre.
        @else
            Gestionás este aviso junto con quien lo publicó.
        @endif
    </p>

    <ul class="mt-3 flex flex-col gap-2 text-sm">
        <li class="flex items-center justify-between gap-2">
            <span>{{ $pet->getCasePost()?->user?->name ?? 'Quien publicó' }} <span class="text-base-content/50">· titular</span></span>
        </li>
        @foreach ($members as $member)
            <li class="flex flex-wrap items-center justify-between gap-2" data-family-member="{{ $member->user_id }}">
                <span>
                    {{ $member->user->name }}
                    <span class="text-base-content/50">· se sumó {{ $member->joined_at->diffForHumans() }}</span>
                    @if ($member->transfer_offered_at)
                        <span class="dui-badge dui-badge-warning dui-badge-sm">Oferta para quedarse a cargo</span>
                    @endif
                </span>
                @if ($isHolder)
                    <span class="flex gap-2">
                        @if (! $member->transfer_offered_at)
                            <form method="POST" action="{{ route('pet.family.transfer.offer', [$pet, $member]) }}">
                                @csrf
                                <button type="submit" class="dui-btn dui-btn-ghost dui-btn-xs">Pasarle el aviso</button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('pet.family.remove', [$pet, $member]) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="dui-btn dui-btn-ghost dui-btn-xs text-error">Sacar</button>
                        </form>
                    </span>
                @endif
            </li>
        @endforeach
    </ul>

    @if ($isHolder)
        @if ($offeredMember)
            <form method="POST" action="{{ route('pet.family.transfer.cancel', $pet) }}" class="mt-2">
                @csrf
                @method('DELETE')
                <button type="submit" class="dui-btn dui-btn-ghost dui-btn-xs">Retirar la oferta a {{ $offeredMember->user->name }}</button>
            </form>
        @endif

        @if ($pendingInvitations->isNotEmpty())
            <p class="mt-3 text-xs text-base-content/60">Invitaciones sin usar</p>
            <ul class="mt-1 flex flex-col gap-1 text-xs">
                @foreach ($pendingInvitations as $invitation)
                    <li class="flex items-center justify-between gap-2" data-family-invitation="{{ $invitation->id }}">
                        <span>
                            {{ $invitation->isForAccount() ? 'Para '.$invitation->invited_email_masked : 'Link' }}
                            · creada {{ $invitation->created_at->diffForHumans() }} · vence {{ $invitation->expires_at->diffForHumans() }}
                        </span>
                        <form method="POST" action="{{ route('pet.family.revoke', [$pet, $invitation]) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="dui-btn dui-btn-ghost dui-btn-xs text-error">Anular</button>
                        </form>
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($inviteBlocker)
            <p class="mt-3 text-xs text-base-content/60">{{ $inviteBlocker }}</p>
        @else
            <form method="POST" action="{{ route('pet.family.invite', $pet) }}" class="mt-3">
                @csrf
                <button type="submit" class="dui-btn dui-btn-sm dui-btn-success">Crear link para sumar a alguien</button>
                <span class="ml-2 text-xs text-base-content/60">Quedan {{ $seatsLeft }} {{ $seatsLeft === 1 ? 'lugar' : 'lugares' }}</span>
            </form>

            <form method="POST" action="{{ route('pet.family.invite-account', $pet) }}" class="mt-3 flex flex-col gap-1" data-family-invite-account>
                @csrf
                <label for="family-invite-email" class="text-xs text-base-content/60">¿Ya tiene cuenta en Misión Mascota? Invitala con su email y le avisamos en la campanita.</label>
                <div class="flex gap-2">
                    <input id="family-invite-email" type="email" name="email" value="{{ old('email') }}" required maxlength="190"
                           placeholder="email@ejemplo.com" class="dui-input dui-input-bordered dui-input-sm w-full">
                    <button type="submit" class="dui-btn dui-btn-sm dui-btn-outline">Invitar</button>
                </div>
                @if (isset($errors) && $errors->has('email'))
                    <p class="text-xs text-error">{{ $errors->first('email') }}</p>
                @endif
            </form>
        @endif
    @else
        @if ($offeredToViewer)
            <div class="mt-3 rounded-lg border border-warning/40 bg-warning/10 p-3 text-sm">
                <p>Te ofrecen quedarte a cargo del aviso. Si aceptás, queda a tu nombre y quien lo publicó sigue en la familia.</p>
                <div class="mt-2 flex gap-2">
                    <form method="POST" action="{{ route('pet.family.transfer.accept', $pet) }}">
                        @csrf
                        <button type="submit" class="dui-btn dui-btn-warning dui-btn-xs">Aceptar</button>
                    </form>
                    <form method="POST" action="{{ route('pet.family.transfer.decline', $pet) }}">
                        @csrf
                        <button type="submit" class="dui-btn dui-btn-ghost dui-btn-xs">No, gracias</button>
                    </form>
                </div>
            </div>
        @endif

        <form method="POST" action="{{ route('pet.family.leave', $pet) }}" class="mt-3">
            @csrf
            <button type="submit" class="dui-btn dui-btn-outline dui-btn-xs">Dejar de gestionar este aviso</button>
        </form>
    @endif
</div>
