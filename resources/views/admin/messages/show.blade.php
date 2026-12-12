@extends('layouts.dashboard')

@section('title', 'Conversación - Misión Mascota')

@section('heading', $summary->title)
@section('subheading', $summary->context ?? '')

@section('content')
    @include('admin._flash')

    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('admin.messages.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">← Volver</a>

        <span class="dui-badge dui-badge-ghost">{{ $conversation->kind->label() }}</span>

        @if ($conversation->pet())
            <a href="{{ route('pet.profile', $conversation->pet()) }}" class="dui-btn dui-btn-ghost dui-btn-sm">Ver ficha de mascota</a>
        @endif

        @if ($conversation->isStaffThread())
            <form method="POST" action="{{ route('admin.messages.mark-unread', $conversation) }}">
                @csrf
                <button type="submit" class="dui-btn dui-btn-outline dui-btn-sm">Marcar como no leída</button>
            </form>
        @else
            @if ($conversation->starter)
                <form method="POST" action="{{ route('admin.messages.start', $conversation->starter) }}">
                    @csrf
                    <button type="submit" class="dui-btn dui-btn-outline dui-btn-sm">Escribirle a {{ $conversation->starter->name }} como equipo</button>
                </form>
            @endif
            @if ($owner)
                <form method="POST" action="{{ route('admin.messages.start', $owner) }}">
                    @csrf
                    <button type="submit" class="dui-btn dui-btn-outline dui-btn-sm">Escribirle a la familia ({{ $owner->name }}) como equipo</button>
                </form>
            @endif
        @endif
    </div>

    @unless ($conversation->isStaffThread())
        <div class="dui-alert dui-alert-info">
            <span>Conversación privada entre miembros. Solo lectura: queda registrado que la abriste.</span>
        </div>
    @endunless

    @if ($conversation->isPostThread() && ! $owner)
        <div class="dui-alert dui-alert-warning">
            <span>La publicación no está asociada a ninguna cuenta: nadie de la familia lee esta conversación todavía.</span>
        </div>
    @endif

    <div class="dui-card border border-base-300 bg-base-100 shadow-sm">
        <div class="flex flex-col gap-4 p-4 sm:p-5">
            @foreach ($messages as $message)
                <div @class([
                    'rounded-lg border p-4',
                    'border-primary/30 bg-primary/5' => $message->sent_as_staff,
                    'border-error/40' => $message->reports->whereNull('resolved_at')->isNotEmpty(),
                    'border-base-300' => ! $message->sent_as_staff && $message->reports->whereNull('resolved_at')->isEmpty(),
                ]) data-message-id="{{ $message->id }}">
                    <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                        <p class="text-sm font-semibold">{{ $message->authorNameFor(auth()->user()) }}</p>
                        <span class="text-xs text-base-content/50" title="{{ $message->created_at }}">{{ $message->created_at->diffForHumans() }}</span>
                    </div>

                    @if ($conversation->isLegacy() && ($message->email || $message->mobile || $message->instagram || $message->nin))
                        <dl class="mb-2 flex flex-wrap gap-x-4 gap-y-1 text-xs text-base-content/70">
                            @if ($message->email)
                                <div><dt class="inline">✉️</dt> <dd class="inline"><a href="mailto:{{ $message->email }}" class="hover:underline">{{ $message->email }}</a></dd></div>
                            @endif
                            @if ($message->mobile)
                                <div><dt class="inline">📱</dt> <dd class="inline"><a href="tel:{{ $message->mobile }}" class="hover:underline">{{ $message->mobile }}</a></dd></div>
                            @endif
                            @if ($message->instagram)
                                <div><dt class="inline">📷</dt> <dd class="inline">{{ $message->instagram }}</dd></div>
                            @endif
                            @if ($message->nin)
                                <div><dt class="inline">🪪</dt> <dd class="inline">{{ $message->nin }}</dd></div>
                            @endif
                        </dl>
                    @endif

                    @if ($message->mentionsMoney() || $message->hasUnverifiedLinks() || $message->containsUrl())
                        <p class="mb-2 text-xs font-medium text-warning">
                            ⚠ {{ $message->mentionsMoney() ? 'Habla de dinero.' : '' }} {{ $message->hasUnverifiedLinks() || $message->containsUrl() ? 'Contiene enlaces.' : '' }}
                        </p>
                    @endif

                    <p class="whitespace-pre-line break-words text-sm">{{ $message->body }}</p>

                    @foreach ($message->reports as $report)
                        <div class="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-lg bg-error/10 px-3 py-2 text-xs">
                            <span>
                                🚩 Reportado por {{ $report->reporter?->name ?? 'un miembro' }} {{ $report->created_at->diffForHumans() }}
                                @if ($report->reason)
                                    — “{{ $report->reason }}”
                                @endif
                            </span>
                            @if ($report->resolved_at)
                                <span class="text-base-content/60">Revisado {{ $report->resolved_at->diffForHumans() }}</span>
                            @else
                                <form method="POST" action="{{ route('admin.messages.reports.resolve', $report) }}" class="flex gap-1">
                                    @csrf
                                    <button type="submit" class="dui-btn dui-btn-xs">Marcar revisado</button>
                                    @if (! $message->sent_as_staff && $message->user)
                                        <button type="submit" name="uphold" value="1" class="dui-btn dui-btn-xs dui-btn-error" title="Registra un reporte confirmado en la reputación de quien escribió">Confirmar reporte</button>
                                    @endif
                                </form>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endforeach
        </div>

        @if ($replyBlocker === null)
            <form method="POST" action="{{ route('admin.messages.reply', $conversation) }}" class="flex flex-col gap-2 border-t border-base-300 p-4 sm:p-5">
                @csrf
                <label for="staff-reply" class="text-sm font-medium">Responder como Equipo Misión Mascota</label>
                <textarea id="staff-reply" name="body" rows="4" required maxlength="{{ \App\Http\Requests\SendInboxMessageRequest::MAX_LENGTH }}"
                          class="dui-textarea dui-textarea-bordered w-full text-sm">{{ old('body') }}</textarea>
                <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm self-end">Enviar</button>
            </form>
        @endif
    </div>
@endsection
