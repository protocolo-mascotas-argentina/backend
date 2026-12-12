@extends('layouts.dashboard')

@section('title', 'Chequeos de estado - Misión Mascota')

@section('content')
    @include('admin._flash')

    <div class="flex flex-col gap-1">
        <h1 class="text-xl font-bold sm:text-2xl">Chequeos de estado</h1>
        <p class="max-w-3xl text-sm text-base-content/70">
            Lo que respondieron las personas cuando les preguntamos si el caso sigue abierto. El chequeo se envía
            desde la publicación, en la sección “Chequeo de estado”.
        </p>
    </div>

    <x-dashboard.panel class="overflow-hidden">
        <div class="flex flex-col gap-4">
            <form method="GET" action="{{ route('admin.checkins.index') }}" class="flex flex-col gap-2 sm:flex-row sm:items-center">
                <input type="hidden" name="estado" value="{{ $currentState }}">
                @if ($currentAnswer !== '')
                    <input type="hidden" name="respuesta" value="{{ $currentAnswer }}">
                @endif

                <label for="q" class="sr-only">Buscar</label>
                <input type="search" id="q" name="q" value="{{ $currentSearch }}" placeholder="MMN 4821 o un email"
                       class="dui-input dui-input-bordered dui-input-sm w-full sm:max-w-xs">

                <div class="flex gap-2">
                    <button type="submit" class="dui-btn dui-btn-sm dui-btn-primary flex-1 sm:flex-none">Buscar</button>
                    @if ($currentSearch !== '')
                        <a href="{{ route('admin.checkins.index', ['estado' => $currentState]) }}"
                           class="dui-btn dui-btn-sm dui-btn-ghost flex-1 sm:flex-none">Limpiar</a>
                    @endif
                </div>
            </form>

            <div class="-mx-4 overflow-x-auto px-4 sm:-mx-5 sm:px-5">
                <div role="tablist" class="dui-tabs dui-tabs-boxed w-max">
                    @foreach (['respondidos' => 'Respondidos', 'pendientes' => 'Esperando', 'vencidos' => 'Vencidos', 'todos' => 'Todos'] as $value => $label)
                        <a role="tab" href="{{ route('admin.checkins.index', ['estado' => $value, 'q' => $currentSearch]) }}"
                           class="dui-tab whitespace-nowrap {{ $currentState === $value ? 'dui-tab-active' : '' }}">
                            {{ $label }}
                            <span class="ml-1.5 text-xs opacity-70">{{ $counts[$value] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>

            <div class="-mx-4 overflow-x-auto px-4 sm:-mx-5 sm:px-5">
                <div class="flex w-max gap-2">
                    <a href="{{ route('admin.checkins.index', ['estado' => $currentState, 'q' => $currentSearch]) }}"
                       class="dui-btn dui-btn-xs whitespace-nowrap {{ $currentAnswer === '' ? 'dui-btn-secondary' : 'dui-btn-ghost' }}">Toda respuesta</a>
                    @foreach ($answers as $answer)
                        <a href="{{ route('admin.checkins.index', ['estado' => $currentState, 'respuesta' => $answer->value, 'q' => $currentSearch]) }}"
                           class="dui-btn dui-btn-xs whitespace-nowrap {{ $currentAnswer === $answer->value ? 'dui-btn-secondary' : 'dui-btn-ghost' }}">
                            {{ $answer->label() }}
                            <span class="ml-1 opacity-70">{{ $answerCounts[$answer->value] ?? 0 }}</span>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    </x-dashboard.panel>

    <div class="flex flex-col gap-3 lg:hidden">
        @forelse ($checkins as $checkin)
            @include('admin.checkins._card', ['checkin' => $checkin])
        @empty
            <x-dashboard.panel>
                <p class="py-4 text-center text-sm text-base-content/60">No hay chequeos con este filtro.</p>
            </x-dashboard.panel>
        @endforelse
    </div>

    <x-dashboard.panel class="hidden lg:block">
        <div class="overflow-x-auto">
            <table class="dui-table dui-table-sm">
                <thead>
                    <tr>
                        <th>Caso</th>
                        <th>Destinatario</th>
                        <th>Respuesta</th>
                        <th>Enviado</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($checkins as $checkin)
                        <tr class="align-top hover:bg-base-200/40">
                            <td>
                                <div class="font-medium">{{ $checkin->post?->pet_name ?? $checkin->pet?->name ?? '—' }}</div>
                                <div class="text-xs text-base-content/60">
                                    {{ $checkin->postTypeLabel() }}
                                    @if ($checkin->pet)
                                        · <span class="font-mono">{{ $checkin->pet->reference() }}</span>
                                    @endif
                                </div>
                            </td>
                            <td>
                                <div class="text-sm">{{ $checkin->name ?? '—' }}</div>
                                <div class="text-xs text-base-content/60 break-all">{{ $checkin->email }}</div>
                            </td>
                            <td>
                                @if ($checkin->isAnswered())
                                    <span class="dui-badge dui-badge-sm {{ $checkin->answer->badgeClass() }}">{{ $checkin->answer->label() }}</span>
                                    <div class="text-xs text-base-content/60">{{ $checkin->responded_at->format('d/m/Y H:i') }}</div>
                                @else
                                    <span class="dui-badge dui-badge-sm {{ $checkin->statusBadgeClass() }}">{{ $checkin->statusLabel() }}</span>
                                    @if ($checkin->opened_at)
                                        <div class="text-xs text-base-content/60">abrió el {{ $checkin->opened_at->format('d/m/Y') }}</div>
                                    @endif
                                @endif
                                @if ($checkin->note)
                                    <p class="mt-1 max-w-md rounded-lg bg-base-200/60 p-2 text-xs text-base-content/80">“{{ $checkin->note }}”</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-xs text-base-content/70">
                                {{ $checkin->sent_at?->format('d/m/Y H:i') ?? '—' }}
                                @if ($checkin->sentBy)
                                    <div class="text-base-content/50">por {{ $checkin->sentBy->name }}</div>
                                @endif
                            </td>
                            <td class="text-right">
                                @if ($checkin->pet)
                                    <a href="{{ route('pet.profile', $checkin->pet) }}#chequeo-estado" target="_blank"
                                       class="dui-btn dui-btn-xs dui-btn-primary">Ver caso</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-6 text-center text-base-content/60">No hay chequeos con este filtro.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-dashboard.panel>

    @if ($checkins->hasPages())
        <div>{{ $checkins->links() }}</div>
    @endif
@endsection
