@extends('layouts.dashboard')

@section('title', 'Archivos de calcos - Misión Mascota')

@section('heading', 'Archivos de calcos')
@section('subheading', 'Archivos para imprenta: pedidos, paquetes y modelos')

@section('content')
    @include('admin._flash')

    @include('admin.calcos._tabs')

    <div class="dui-join">
        @foreach($statuses as $option)
            <a href="{{ route('admin.calcos.requests.index', ['estado' => $option->value]) }}"
               class="dui-btn dui-btn-sm dui-join-item {{ $status === $option ? 'dui-btn-active' : '' }}">
                {{ $option->label() }}s
                <span class="dui-badge dui-badge-sm">{{ $counts[$option->value] ?? 0 }}</span>
            </a>
        @endforeach
    </div>

    <div class="flex flex-col gap-4">
        @forelse($requests as $accessRequest)
            <article class="rounded-xl border border-base-300 bg-base-100 p-4 sm:p-5">
                <header class="flex flex-wrap items-start gap-3">
                    <div class="flex-1">
                        <p class="font-semibold">
                            {{ $accessRequest->user->name }}
                            <span class="font-normal text-base-content/60">· {{ $accessRequest->user->email }}</span>
                        </p>
                        <p class="text-sm text-base-content/60">
                            Pedido el {{ $accessRequest->created_at->format('d/m/Y H:i') }}
                            @if($accessRequest->reviewed_at)
                                · revisado el {{ $accessRequest->reviewed_at->format('d/m/Y') }} por {{ $accessRequest->reviewer?->name ?? '—' }}
                            @endif
                        </p>
                    </div>
                    @if($accessRequest->user->calcoAccessBlock)
                        <span class="dui-badge dui-badge-error">Cuenta bloqueada</span>
                    @endif
                    @if($accessRequest->approved_until)
                        <span class="dui-badge {{ $accessRequest->approved_until->isFuture() ? 'dui-badge-success' : 'dui-badge-ghost' }}">
                            {{ $accessRequest->approved_until->isFuture() ? 'Vigente' : 'Venció' }} hasta {{ $accessRequest->approved_until->format('d/m/Y') }}
                        </span>
                    @endif
                </header>

                <dl class="mt-4 grid gap-x-6 gap-y-2 text-sm sm:grid-cols-2">
                    <div><dt class="inline text-base-content/60">Modelos pedidos:</dt> <dd class="inline">{{ $accessRequest->requestedModels->pluck('name')->implode(', ') }}</dd></div>
                    @if($accessRequest->approvedModels->isNotEmpty())
                        <div><dt class="inline text-base-content/60">Modelos aprobados:</dt> <dd class="inline">{{ $accessRequest->approvedModels->pluck('name')->implode(', ') }}</dd></div>
                    @endif
                    <div><dt class="inline text-base-content/60">Cantidad estimada:</dt> <dd class="inline">{{ $accessRequest->quantity }}</dd></div>
                    <div><dt class="inline text-base-content/60">Dónde:</dt> <dd class="inline">{{ $accessRequest->city }}, {{ $accessRequest->province }}</dd></div>
                    <div><dt class="inline text-base-content/60">Para pegar en:</dt> <dd class="inline">{{ $accessRequest->placementCases()->map->label()->implode(' · ') }}</dd></div>
                    <div><dt class="inline text-base-content/60">Imprenta:</dt> <dd class="inline">{{ $accessRequest->print_shop ?: '—' }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-base-content/60">Por qué quiere sumarse:</dt> <dd class="mt-1 whitespace-pre-line">{{ $accessRequest->reason }}</dd></div>
                    @if($accessRequest->review_note)
                        <div class="sm:col-span-2"><dt class="text-base-content/60">Nota de la revisión:</dt> <dd class="mt-1 whitespace-pre-line">{{ $accessRequest->review_note }}</dd></div>
                    @endif
                </dl>

                @if($accessRequest->status === \App\Enums\CalcoAccessRequestStatus::Pending)
                    <div class="mt-5 grid gap-4 border-t border-base-300 pt-4 lg:grid-cols-2">
                        <form method="POST" action="{{ route('admin.calcos.requests.approve', $accessRequest) }}" class="flex flex-col gap-3">
                            @csrf
                            <p class="text-sm font-semibold">Aprobar por {{ $approvalDays }} días</p>
                            <div class="flex flex-wrap gap-3">
                                @foreach($models as $model)
                                    <label class="flex items-center gap-2 text-sm">
                                        <input type="checkbox" name="models[]" value="{{ $model->id }}" class="dui-checkbox dui-checkbox-sm"
                                               @checked($accessRequest->requestedModels->contains($model))>
                                        {{ $model->name }}
                                    </label>
                                @endforeach
                            </div>
                            <input type="text" name="note" maxlength="1000" placeholder="Nota para el email (opcional)" class="dui-input dui-input-bordered dui-input-sm">
                            <button type="submit" class="dui-btn dui-btn-success dui-btn-sm self-start">Aprobar</button>
                        </form>

                        <form method="POST" action="{{ route('admin.calcos.requests.reject', $accessRequest) }}" class="flex flex-col gap-3">
                            @csrf
                            <p class="text-sm font-semibold">Rechazar</p>
                            <textarea name="note" required minlength="5" maxlength="1000" rows="2" placeholder="Motivo: se lo enviamos por email" class="dui-textarea dui-textarea-bordered dui-textarea-sm"></textarea>
                            <button type="submit" class="dui-btn dui-btn-outline dui-btn-sm self-start">Rechazar</button>
                        </form>
                    </div>
                @endif

                <details class="mt-4 text-sm">
                    <summary class="cursor-pointer text-base-content/60">Bloqueo de la cuenta para calcos</summary>
                    @if($accessRequest->user->calcoAccessBlock)
                        <p class="mt-2">Bloqueada: {{ $accessRequest->user->calcoAccessBlock->reason }}</p>
                        <form method="POST" action="{{ route('admin.calcos.blocks.destroy', $accessRequest->user) }}" class="mt-2">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="dui-btn dui-btn-ghost dui-btn-xs">Desbloquear</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('admin.calcos.blocks.store', $accessRequest->user) }}" class="mt-2 flex flex-wrap gap-2">
                            @csrf
                            <input type="text" name="reason" required minlength="5" maxlength="1000" placeholder="Motivo del bloqueo" class="dui-input dui-input-bordered dui-input-xs flex-1">
                            <button type="submit" class="dui-btn dui-btn-error dui-btn-xs">Bloquear para calcos</button>
                        </form>
                        <p class="mt-1 text-xs text-base-content/60">No puede pedir ni descargar archivos. Sus pedidos pendientes se cierran sin email.</p>
                    @endif
                </details>
            </article>
        @empty
            <p class="rounded-xl border border-dashed border-base-300 p-8 text-center text-base-content/60">No hay pedidos en este estado.</p>
        @endforelse
    </div>

    {{ $requests->links() }}
@endsection
