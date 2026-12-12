{{-- "Recibidos": found cases partners pushed to us (MEIDAM-AR Intercambio,
     cases:write). Expects $inboundEnabled, $backlogAlert, $inboundCases. --}}
<section id="recibidos" class="mb-6 rounded-lg bg-white shadow dark:bg-gray-800">
    <div class="flex flex-wrap items-start justify-between gap-4 p-4">
        <div>
            <h2 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Recibidos</h2>
            <p class="text-sm text-gray-500 dark:text-gray-400">
                Casos encontrados que otras plataformas nos publican. Se muestran con su fuente, sin mensajes ni datos de contacto: todo contacto va a su plataforma.
            </p>
        </div>
        <form method="POST" action="{{ route('admin.exchange-inbound.settings') }}" class="flex flex-wrap items-end gap-3 text-sm" data-inbound-settings>
            @csrf
            <input type="hidden" name="inbound_enabled" value="0">
            <label class="flex items-center gap-2 text-gray-800 dark:text-gray-200">
                <input type="checkbox" name="inbound_enabled" value="1" @checked($inboundEnabled)>
                Recibir casos
            </label>
            <label class="flex flex-col gap-1 text-gray-800 dark:text-gray-200">
                Avisar por Telegram desde
                <input type="number" name="backlog_alert" min="1" max="1000" value="{{ $backlogAlert }}" class="dui-input dui-input-bordered dui-input-sm w-24">
            </label>
            <button type="submit" class="dui-btn dui-btn-sm">Guardar</button>
        </form>
    </div>

    @if ($inboundCases->isEmpty())
        <p class="px-4 pb-4 text-sm text-gray-500 dark:text-gray-400">No hay casos recibidos para revisar.</p>
    @else
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-gray-200 text-left text-gray-500 dark:border-gray-700 dark:text-gray-400">
                        <th class="px-4 py-2 text-xs font-medium uppercase">Ref.</th>
                        <th class="px-4 py-2 text-xs font-medium uppercase">Caso</th>
                        <th class="px-4 py-2 text-xs font-medium uppercase">Estado</th>
                        <th class="px-4 py-2 text-xs font-medium uppercase">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @foreach ($inboundCases as $inbound)
                        <tr class="align-top text-gray-800 dark:text-gray-200" data-inbound-case="{{ $inbound->id }}">
                            <td class="whitespace-nowrap px-4 py-3 font-mono">{{ $inbound->reference() }}</td>
                            <td class="max-w-md px-4 py-3">
                                <a href="{{ $inbound->origin_url }}" class="underline" target="_blank" rel="noopener noreferrer">{{ $inbound->origin_id }}</a>
                                <span class="font-mono text-xs text-gray-500 dark:text-gray-400">{{ $inbound->partner->publisher }}</span>
                                @if ($inbound->foundPet?->petable)
                                    · <a href="{{ route('pet.profile', $inbound->foundPet->petable) }}" class="underline" target="_blank">nuestra ficha</a>
                                @endif
                                <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                    {{ $inbound->caseDocument()['found_at'] ?? '' }} ·
                                    {{ $inbound->caseDocument()['location']['city'] ?? '' }}, {{ $inbound->caseDocument()['location']['state'] ?? '' }} ·
                                    {{ count($inbound->photoUrls()) }} fotos · {{ $inbound->pushes }} envíos
                                </div>
                                @if ($inbound->petDocument()['description'] ?? null)
                                    <div class="mt-1 text-xs">{{ Str::limit($inbound->petDocument()['description'], 160) }}</div>
                                @endif
                                @if ($inbound->duplicateOf?->petable)
                                    <div class="mt-1 text-xs font-semibold text-amber-700 dark:text-amber-300">
                                        Posible duplicado de <a href="{{ route('pet.profile', $inbound->duplicateOf->petable) }}" class="underline" target="_blank">{{ $inbound->duplicateOf->petable->reference() }}</a>
                                    </div>
                                @endif
                                @if ($inbound->status->value === 'published' && $inbound->foundPet?->comparisons?->isNotEmpty())
                                    <ul class="mt-2 flex flex-col gap-2 text-xs">
                                        @foreach ($inbound->foundPet->comparisons->take(5) as $comparison)
                                            <li class="flex flex-wrap items-center gap-2">
                                                <a href="{{ route('pet.matches.show', $comparison) }}" class="underline" target="_blank">{{ $comparison->reference() }}</a>
                                                <span class="font-mono">{{ (int) $comparison->match }}%</span>
                                                @if ($inbound->outboundMatches->firstWhere('pet_comparison_id', $comparison->id))
                                                    <span class="text-gray-500 dark:text-gray-400">avisada ({{ $inbound->outboundMatches->firstWhere('pet_comparison_id', $comparison->id)->status }})</span>
                                                @else
                                                    <form method="POST" action="{{ route('admin.exchange-inbound.send-match', [$inbound, $comparison]) }}" class="flex items-center gap-1">
                                                        @csrf
                                                        <input type="text" name="note" maxlength="1000" placeholder="Qué viste (sin contactos)" class="dui-input dui-input-bordered dui-input-xs">
                                                        <button type="submit" class="dui-btn dui-btn-xs">Verificada: avisar a {{ $inbound->partner->name }}</button>
                                                    </form>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $inbound->status->badgeClass() }}">{{ $inbound->status->label() }}</span>
                                @if ($inbound->hidden_at)
                                    <div class="mt-1 text-xs text-red-700 dark:text-red-300">Oculto desde {{ $inbound->hidden_at->format('d/m/Y') }}</div>
                                @endif
                                @if ($inbound->reason)
                                    <div class="mt-1 text-xs">{{ $inbound->reason }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex flex-col gap-2">
                                    @if ($inbound->status->value === 'held')
                                        <form method="POST" action="{{ route('admin.exchange-inbound.approve', $inbound) }}">
                                            @csrf
                                            <button type="submit" class="dui-btn dui-btn-xs dui-btn-success">Publicar</button>
                                        </form>
                                    @endif
                                    @if (in_array($inbound->status->value, ['held', 'published', 'failed'], true))
                                        <form method="POST" action="{{ route('admin.exchange-inbound.reject', $inbound) }}" class="flex flex-col gap-1">
                                            @csrf
                                            <input type="text" name="reason" required minlength="5" maxlength="500" placeholder="Motivo (lo ve la plataforma)" class="dui-input dui-input-bordered dui-input-xs">
                                            <button type="submit" class="dui-btn dui-btn-xs dui-btn-error dui-btn-outline">Rechazar</button>
                                        </form>
                                    @endif
                                    @if ($inbound->hidden_at)
                                        <form method="POST" action="{{ route('admin.exchange-inbound.restore', $inbound) }}">
                                            @csrf
                                            <button type="submit" class="dui-btn dui-btn-xs">Volver a mostrar</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
