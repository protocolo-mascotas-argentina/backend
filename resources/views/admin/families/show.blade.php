@extends('layouts.dashboard')

@section('title', 'Familia de '.($post->pet_name ?: 'un aviso').' - Misión Mascota')

@section('heading', 'Familia de MMN '.$post->petable_id)
@section('subheading', ($post->pet_name ?: 'Sin nombre').' · '.($type === 'perdido' ? 'Perdido' : 'Encontrado'))

@section('content')
    @include('admin._flash')

    <div class="flex flex-wrap gap-2">
        <a href="{{ route('admin.families.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">← Todas las familias</a>
        <a href="{{ route('pet.profile', $post->petable_id) }}" target="_blank" class="dui-btn dui-btn-outline dui-btn-sm">Ver el aviso</a>
    </div>

    <section class="rounded-xl border border-base-300 bg-base-100 p-4">
        <h2 class="mb-3 font-semibold">Personas</h2>
        <ul class="flex flex-col gap-2 text-sm">
            <li>
                <span class="font-medium">{{ $post->user?->name ?? 'Sin cuenta' }}</span>
                @if($post->user)
                    <span class="text-base-content/60">· {{ $post->user->email }}</span>
                @endif
                <span class="dui-badge dui-badge-primary dui-badge-sm">Titular</span>
            </li>
            @forelse($members as $member)
                <li class="flex flex-wrap items-center justify-between gap-2" data-admin-member="{{ $member->id }}">
                    <span class="{{ $member->trashed() ? 'text-base-content/50' : '' }}">
                        <span class="font-medium">{{ $member->user?->name ?? 'Cuenta eliminada' }}</span>
                        @if($member->user)
                            <span class="text-base-content/60">· {{ $member->user->email }}</span>
                        @endif
                        · se sumó el {{ $member->joined_at->format('d/m/Y') }}
                        @if($member->addedBy)
                            (invitó {{ $member->addedBy->name }})
                        @endif
                        @if($member->trashed())
                            · salió el {{ $member->deleted_at->format('d/m/Y') }}
                        @endif
                        @if($member->was_holder_at)
                            <span class="dui-badge dui-badge-ghost dui-badge-sm">Ex titular</span>
                        @endif
                        @if($member->transfer_offered_at && ! $member->trashed())
                            <span class="dui-badge dui-badge-warning dui-badge-sm">Oferta para quedarse a cargo</span>
                        @endif
                    </span>
                    @unless($member->trashed())
                        <form method="POST" action="{{ route('admin.families.members.remove', [$type, $post->id, $member]) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="dui-btn dui-btn-ghost dui-btn-xs text-error">Sacar de la familia</button>
                        </form>
                    @endunless
                </li>
            @empty
                <li class="text-base-content/60">Nadie se sumó todavía.</li>
            @endforelse
        </ul>
    </section>

    <section class="rounded-xl border border-base-300 bg-base-100 p-4">
        <h2 class="mb-3 font-semibold">Invitaciones</h2>
        @if($invitations->isEmpty())
            <p class="text-sm text-base-content/60">No hubo invitaciones.</p>
        @else
            <div class="overflow-x-auto">
                <table class="dui-table dui-table-sm">
                    <thead>
                        <tr>
                            <th>Tipo</th>
                            <th>Creada</th>
                            <th>Estado</th>
                            <th>Detalle</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($invitations as $invitation)
                            <tr data-admin-invitation="{{ $invitation->id }}">
                                <td>
                                    @if($invitation->isForAccount())
                                        Email {{ $invitation->invited_email_masked }}
                                        @unless($invitation->invited_user_id)
                                            <span class="text-base-content/50">(no llegó a nadie)</span>
                                        @endunless
                                    @else
                                        Link
                                    @endif
                                </td>
                                <td>{{ $invitation->created_at->format('d/m/Y H:i') }} · {{ $invitation->creator?->name }}</td>
                                <td>{{ $invitationStates[$invitation->id] }}</td>
                                <td class="text-base-content/60">
                                    @if($invitation->acceptedBy)
                                        {{ $invitation->acceptedBy->name }} · {{ $invitation->accepted_at->format('d/m/Y') }}
                                    @elseif($invitation->isPending())
                                        vence {{ $invitation->expires_at->diffForHumans() }}
                                    @endif
                                </td>
                                <td>
                                    @if($invitation->isPending())
                                        <form method="POST" action="{{ route('admin.families.invitations.revoke', [$type, $post->id, $invitation]) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="dui-btn dui-btn-ghost dui-btn-xs text-error">Anular</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    <section class="rounded-xl border border-base-300 bg-base-100 p-4">
        <h2 class="mb-3 font-semibold">Actividad de la familia</h2>
        @if($activity->isEmpty())
            <p class="text-sm text-base-content/60">Sin movimientos registrados.</p>
        @else
            <ul class="flex flex-col gap-1 text-sm">
                @foreach($activity as $entry)
                    <li>
                        <span class="text-base-content/60">{{ $entry->created_at->format('d/m/Y H:i') }}</span>
                        · {{ $entry->causer?->name ?? 'Sistema' }} {{ $entry->description }}
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
@endsection
