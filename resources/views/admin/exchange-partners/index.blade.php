@extends('layouts.admin')

@section('title', 'Plataformas de intercambio')

@section('content')
    <div class="container mx-auto p-6">
        <div class="mb-6">
            <h1 class="text-2xl font-semibold text-gray-900 dark:text-gray-100">Plataformas de intercambio</h1>
            <p class="text-sm text-gray-500 dark:text-gray-400">
                Quién intercambia casos con nosotros mediante <a href="{{ route('developers.exchange') }}" class="underline">MEIDAM-AR Intercambio</a>.
                Pausar rechaza sus claves al instante; revocar además las borra.
            </p>
        </div>

        <div class="mb-6">
            @include('admin._flash')
        </div>

        <div class="mb-6 grid grid-cols-2 gap-4 lg:grid-cols-4">
            <div class="rounded-lg bg-white p-4 shadow dark:bg-gray-800">
                <div class="text-sm text-gray-500 dark:text-gray-400">Intercambio</div>
                <div class="mt-1 text-2xl font-bold {{ $enabled ? 'text-emerald-600 dark:text-emerald-400' : 'text-gray-500 dark:text-gray-400' }}">{{ $enabled ? 'Encendido' : 'Apagado' }}</div>
            </div>
            <div class="rounded-lg bg-white p-4 shadow dark:bg-gray-800">
                <div class="text-sm text-gray-500 dark:text-gray-400">Casos compartidos</div>
                <div class="mt-1 text-3xl font-bold text-gray-900 dark:text-gray-100">{{ number_format($sharedCases) }}</div>
            </div>
        </div>

        @include('admin.exchange-partners._inbound')

        @if ($proposals->isNotEmpty())
            <div class="mb-6 overflow-x-auto rounded-lg bg-white shadow dark:bg-gray-800">
                <h2 class="px-4 pt-4 text-lg font-semibold text-gray-900 dark:text-gray-100">Coincidencias propuestas por otras plataformas</h2>
                <p class="px-4 text-sm text-gray-500 dark:text-gray-400">Una persona de la otra plataforma ya las revisó. Abrí ambos casos y decidí.</p>
                <table class="mt-2 min-w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 text-left text-gray-500 dark:border-gray-700 dark:text-gray-400">
                            <th class="px-4 py-2 text-xs font-medium uppercase">Ref.</th>
                            <th class="px-4 py-2 text-xs font-medium uppercase">Nuestro caso</th>
                            <th class="px-4 py-2 text-xs font-medium uppercase">Su caso</th>
                            <th class="px-4 py-2 text-xs font-medium uppercase">Puntaje y nota</th>
                            <th class="px-4 py-2 text-xs font-medium uppercase">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @foreach ($proposals as $proposal)
                            <tr class="align-top text-gray-800 dark:text-gray-200">
                                <td class="whitespace-nowrap px-4 py-3 font-mono">{{ $proposal->reference() }}</td>
                                <td class="px-4 py-3">
                                    @if ($proposal->post?->petable)
                                        <a href="{{ route('pet.profile', $proposal->post->petable) }}" class="underline" target="_blank">{{ $proposal->origin_id }}</a>
                                    @else
                                        {{ $proposal->origin_id }}
                                    @endif
                                </td>
                                <td class="px-4 py-3">
                                    <a href="{{ $proposal->candidate_url }}" class="underline" target="_blank" rel="noopener noreferrer">{{ $proposal->candidate_id }}</a>
                                    <div class="font-mono text-xs text-gray-500 dark:text-gray-400">{{ $proposal->partner->publisher }}</div>
                                </td>
                                <td class="max-w-sm px-4 py-3 text-xs">
                                    @if ($proposal->score !== null)
                                        <span class="font-mono">{{ $proposal->score }}%</span>
                                    @endif
                                    {{ $proposal->note }}
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex gap-2">
                                        <form method="POST" action="{{ route('admin.exchange-partners.proposals.resolve', $proposal) }}">
                                            @csrf
                                            <input type="hidden" name="status" value="reviewed">
                                            <button type="submit" class="dui-btn dui-btn-xs dui-btn-success">Revisada</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.exchange-partners.proposals.resolve', $proposal) }}">
                                            @csrf
                                            <input type="hidden" name="status" value="discarded">
                                            <button type="submit" class="dui-btn dui-btn-xs dui-btn-outline">Descartar</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        <div class="overflow-x-auto rounded-lg bg-white shadow dark:bg-gray-800">
            @if ($partners->isEmpty())
                <p class="p-6 text-sm text-gray-500 dark:text-gray-400">Ninguna plataforma pidió acceso todavía.</p>
            @else
                <table class="min-w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-200 text-left text-gray-500 dark:border-gray-700 dark:text-gray-400">
                            <th class="px-4 py-2 text-xs font-medium uppercase">Plataforma</th>
                            <th class="px-4 py-2 text-xs font-medium uppercase">Estado</th>
                            <th class="px-4 py-2 text-xs font-medium uppercase">Propósito</th>
                            <th class="px-4 py-2 text-right text-xs font-medium uppercase">Llamadas 7 días</th>
                            <th class="px-4 py-2 text-xs font-medium uppercase">Último uso</th>
                            <th class="px-4 py-2 text-xs font-medium uppercase">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @foreach ($partners as $partner)
                            <tr class="align-top text-gray-800 dark:text-gray-200">
                                <td class="px-4 py-3">
                                    <a href="{{ route('admin.exchange-partners.show', $partner) }}" class="font-semibold underline">{{ $partner->name }}</a>
                                    <div class="font-mono text-xs text-gray-500 dark:text-gray-400">{{ $partner->publisher }}</div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400">{{ $partner->contact_email }} · {{ $partner->user?->name }}</div>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $partner->status->badgeClass() }}">{{ $partner->status->label() }}</span>
                                    @if ($partner->abilities)
                                        <div class="mt-1 font-mono text-xs text-gray-500 dark:text-gray-400">{{ implode(', ', $partner->abilities) }}</div>
                                    @endif
                                </td>
                                <td class="max-w-sm px-4 py-3 text-xs">{{ $partner->purpose }}</td>
                                <td class="px-4 py-3 text-right font-mono">{{ number_format($usage[$partner->id] ?? 0) }}</td>
                                <td class="whitespace-nowrap px-4 py-3 text-xs">{{ $partner->last_used_at?->format('d/m/Y H:i') ?? '—' }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex flex-col gap-2">
                                        @unless ($partner->isActive())
                                            <form method="POST" action="{{ route('admin.exchange-partners.approve', $partner) }}" class="flex flex-col gap-1">
                                                @csrf
                                                @foreach ($abilities as $ability)
                                                    <label class="flex items-center gap-1 font-mono text-xs">
                                                        <input type="checkbox" name="abilities[]" value="{{ $ability }}" @checked(in_array($ability, $partner->abilities ?? ['cases:read', 'search'], true))>
                                                        {{ $ability }}
                                                    </label>
                                                @endforeach
                                                <button type="submit" class="dui-btn dui-btn-xs dui-btn-success">{{ $partner->isPending() ? 'Aprobar' : 'Reactivar' }}</button>
                                            </form>
                                        @endunless
                                        @if ($partner->isActive())
                                            <form method="POST" action="{{ route('admin.exchange-partners.pause', $partner) }}">
                                                @csrf
                                                <button type="submit" class="dui-btn dui-btn-xs dui-btn-warning">Pausar</button>
                                            </form>
                                        @endif
                                        <form method="POST" action="{{ route('admin.exchange-partners.revoke', $partner) }}">
                                            @csrf
                                            <button type="submit" class="dui-btn dui-btn-xs dui-btn-error dui-btn-outline">Revocar</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>
@endsection
