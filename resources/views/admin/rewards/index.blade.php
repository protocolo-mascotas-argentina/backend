@extends('layouts.dashboard')

@section('title', 'Recompensas - Misión Mascota')

@section('content')
    @include('admin._flash')

    <div class="flex flex-col gap-1">
        <h1 class="text-xl font-bold sm:text-2xl">Recompensas</h1>
        <p class="max-w-3xl text-sm text-base-content/70">
            Sólo para el equipo. En perdidos, lo que ofrece la familia: el público sólo ve "Hay Recompensa".
            En encontrados, cómo prefiere que se le agradezca quien tiene a la mascota: nunca se publica.
        </p>
    </div>

    <x-dashboard.panel class="overflow-hidden">
        <div class="flex flex-col gap-4">
            <div class="-mx-4 overflow-x-auto px-4 sm:-mx-5 sm:px-5">
                <div role="tablist" class="dui-tabs dui-tabs-boxed w-max">
                    @foreach (['lost' => 'Perdidos · ofrecen', 'found' => 'Encontrados · piden'] as $value => $label)
                        <a role="tab" href="{{ route('admin.rewards.index', ['tab' => $value, 'estado' => $currentStatus, 'q' => $currentSearch]) }}"
                           class="dui-tab whitespace-nowrap {{ $currentTab === $value ? 'dui-tab-active' : '' }}">
                            {{ $label }}
                            <span class="ml-1.5 text-xs opacity-70">{{ $counts[$value] }}</span>
                        </a>
                    @endforeach
                </div>
            </div>

            <form method="GET" action="{{ route('admin.rewards.index') }}" class="flex flex-col gap-2 sm:flex-row sm:items-center">
                @foreach (array_diff_key($filters, ['q' => true]) as $name => $value)
                    <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                @endforeach

                <label for="q" class="sr-only">Buscar</label>
                <input type="search" id="q" name="q" value="{{ $currentSearch }}" placeholder="MMN 4821 o un nombre"
                       class="dui-input dui-input-bordered dui-input-sm w-full sm:max-w-xs">

                <div class="flex gap-2">
                    <button type="submit" class="dui-btn dui-btn-sm dui-btn-primary flex-1 sm:flex-none">Buscar</button>
                    @if ($currentSearch !== '')
                        <a href="{{ route('admin.rewards.index', array_diff_key($filters, ['q' => true])) }}"
                           class="dui-btn dui-btn-sm dui-btn-ghost flex-1 sm:flex-none">Limpiar</a>
                    @endif
                </div>
            </form>

            <div class="-mx-4 overflow-x-auto px-4 sm:-mx-5 sm:px-5">
                <div class="flex w-max gap-2">
                    @foreach ($statuses as $value => $status)
                        <a href="{{ route('admin.rewards.index', [...$filters, 'estado' => $value]) }}"
                           class="dui-btn dui-btn-xs whitespace-nowrap {{ $currentStatus === $value ? 'dui-btn-secondary' : 'dui-btn-ghost' }}">{{ $status->label() }}</a>
                    @endforeach
                    <a href="{{ route('admin.rewards.index', [...$filters, 'estado' => 'todos']) }}"
                       class="dui-btn dui-btn-xs whitespace-nowrap {{ $currentStatus === 'todos' ? 'dui-btn-secondary' : 'dui-btn-ghost' }}">Todos</a>
                </div>
            </div>

            @if ($currentTab === 'found')
                <div class="-mx-4 overflow-x-auto px-4 sm:-mx-5 sm:px-5">
                    <div class="flex w-max gap-2">
                        <a href="{{ route('admin.rewards.index', array_diff_key($filters, ['tipo' => true])) }}"
                           class="dui-btn dui-btn-xs whitespace-nowrap {{ $currentPreference === null ? 'dui-btn-secondary' : 'dui-btn-ghost' }}">Toda preferencia</a>
                        @foreach ($preferences as $preference)
                            <a href="{{ route('admin.rewards.index', [...$filters, 'tipo' => $preference->value]) }}"
                               class="dui-btn dui-btn-xs whitespace-nowrap {{ $currentPreference === $preference ? 'dui-btn-secondary' : 'dui-btn-ghost' }}">{{ $preference->label() }}</a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </x-dashboard.panel>

    <div class="flex flex-col gap-3 lg:hidden">
        @forelse ($posts as $post)
            @include('admin.rewards._card', ['post' => $post])
        @empty
            <x-dashboard.panel>
                <p class="py-4 text-center text-sm text-base-content/60">No hay recompensas con este filtro.</p>
            </x-dashboard.panel>
        @endforelse
    </div>

    <x-dashboard.panel class="hidden lg:block">
        <div class="overflow-x-auto">
            <table class="dui-table dui-table-sm">
                <thead>
                    <tr>
                        <th>Caso</th>
                        <th>Zona</th>
                        <th>{{ $currentTab === 'found' ? 'Encontrado' : 'Perdido' }}</th>
                        <th>Estado</th>
                        @if ($currentTab === 'found')
                            <th>Preferencia</th>
                        @endif
                        <th>
                            <a href="{{ route('admin.rewards.index', $sortByAmount ? array_diff_key($filters, ['orden' => true]) : [...$filters, 'orden' => 'monto']) }}"
                               class="dui-link dui-link-hover" title="{{ $sortByAmount ? 'Ordenar por fecha' : 'Ordenar por monto' }}">
                                Monto {{ $sortByAmount ? '↓' : '' }}
                            </a>
                        </th>
                        <th>Nota</th>
                        @if ($currentTab === 'lost')
                            <th>Activada</th>
                        @endif
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($posts as $post)
                        <tr class="align-top hover:bg-base-200/40">
                            <td>
                                <div class="flex items-center gap-3">
                                    <img src="{{ $post->getThumbnailURL() }}" alt="" loading="lazy" class="h-10 w-10 shrink-0 rounded-lg object-cover">
                                    <div>
                                        <div class="font-medium">{{ $post->pet_name ?: '—' }}</div>
                                        <div class="text-xs text-base-content/60">
                                            <span class="font-mono">{{ $post->petable->reference() }}</span>
                                            · {{ $speciesLabels[$post->petable->species] ?? '—' }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="text-xs text-base-content/70">
                                {{ $post->location?->city ?: '—' }}
                                <div class="text-base-content/50">{{ $post->location?->state }}</div>
                            </td>
                            <td class="whitespace-nowrap text-xs text-base-content/70">{{ $post->occurredAt()?->format('d/m/Y') ?? '—' }}</td>
                            <td>
                                @if ($statuses->has($post->status))
                                    <span class="dui-badge dui-badge-sm {{ $statuses[$post->status]->badgeClass() }}">{{ $statuses[$post->status]->label() }}</span>
                                @endif
                            </td>
                            @if ($currentTab === 'found')
                                <td class="text-xs">{{ $post->reward_type?->label() ?? '—' }}</td>
                            @endif
                            <td class="whitespace-nowrap font-semibold">{{ $post->rewardDisplayAmount() ?? '—' }}</td>
                            <td>
                                @if ($post->reward_text)
                                    <p class="max-w-xs whitespace-pre-line text-xs text-base-content/80">{{ $post->reward_text }}</p>
                                @else
                                    <span class="text-base-content/40">—</span>
                                @endif
                            </td>
                            @if ($currentTab === 'lost')
                                <td class="whitespace-nowrap text-xs text-base-content/70">
                                    {{ $enabledAt[$post->id]?->format('d/m/Y') ?? '—' }}
                                </td>
                            @endif
                            <td class="text-right">
                                <a href="{{ route('pet.profile', $post->petable) }}" target="_blank"
                                   class="dui-btn dui-btn-xs dui-btn-primary">Ver caso</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-6 text-center text-base-content/60">No hay recompensas con este filtro.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-dashboard.panel>

    @if ($posts->hasPages())
        <div>{{ $posts->links() }}</div>
    @endif
@endsection
