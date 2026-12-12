<div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
    <x-dashboard.stat
        label="Publicaciones"
        :value="number_format($stats['total'], 0, ',', '.')"
        hint="Con fecha de expiración"
        icon="paw"
        tone="primary" />

    <x-dashboard.stat
        label="Pendientes de envío"
        :value="number_format($stats['pending'], 0, ',', '.')"
        :hint="'Expiradas hace 0–'.$reminderWindowDays.' días'"
        icon="clock"
        :tone="$stats['pending'] > 0 ? 'warning' : 'success'" />

    <x-dashboard.stat
        label="Expiradas"
        :value="number_format($stats['expired'], 0, ',', '.')"
        hint="Siguen activas y vencidas"
        icon="warning"
        tone="error" />

    <x-dashboard.stat
        label="Recordatorios enviados"
        :value="number_format($stats['reminded'], 0, ',', '.')"
        hint="Ya recibieron el aviso"
        icon="check"
        tone="success" />
</div>

<div class="dui-card border border-base-300 bg-base-100 shadow-sm">
    <div class="flex flex-wrap items-center gap-2 p-4 sm:p-5">
        <a href="{{ route($indexRoute) }}"
           @class(['dui-btn dui-btn-xs', 'dui-btn-primary' => ! $filter, 'dui-btn-ghost' => (bool) $filter])>
            Todas <span class="opacity-70">({{ number_format($stats['total']) }})</span>
        </a>

        @foreach ($availableFilters as $filterKey => $filterLabel)
            <a href="{{ route($indexRoute, ['filter' => $filterKey]) }}"
               @class(['dui-btn dui-btn-xs', 'dui-btn-primary' => $filter === $filterKey, 'dui-btn-ghost' => $filter !== $filterKey])>
                {{ $filterLabel }} <span class="opacity-70">({{ number_format($stats[$filterKey]) }})</span>
            </a>
        @endforeach
    </div>
</div>

<div class="dui-alert dui-alert-info">
    <div class="text-sm">
        <p class="mb-2 font-semibold">Cómo funciona el sistema de recordatorios</p>
        <ul class="list-inside list-disc">
            <li>Se envían automáticamente todos los días a las 09:00.</li>
            <li>Sólo para publicaciones expiradas hace 0–{{ $reminderWindowDays }} días.</li>
            <li>Un recordatorio por publicación, a menos que se renueve.</li>
            <li>Desde esta pantalla podés enviarlos a mano.</li>
            <li>«Forzar envío» ignora las validaciones: usalo con cuidado.</li>
        </ul>
    </div>
</div>

<div class="dui-card border border-base-300 bg-base-100 shadow-sm" x-data="expiryReminders">
    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-base-300 px-4 py-3 sm:px-5">
        <p class="text-sm text-base-content/60">{{ number_format($posts->total(), 0, ',', '.') }} publicaciones</p>
        @if ($posts->hasPages())
            <p class="text-xs text-base-content/40">Página {{ $posts->currentPage() }} de {{ $posts->lastPage() }}</p>
        @endif
    </div>

    <div class="overflow-x-auto">
        <table class="dui-table dui-table-sm">
            <thead>
                <tr>
                    <th>Ficha</th>
                    <th>Mascota</th>
                    <th class="hidden md:table-cell">Email</th>
                    <th class="hidden sm:table-cell">Expira</th>
                    <th>Días</th>
                    <th>Recordatorio</th>
                    <th class="hidden xl:table-cell">Renovaciones</th>
                    <th class="hidden xl:table-cell">Última señal</th>
                    <th class="hidden lg:table-cell">Estado</th>
                    <th class="text-right">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($rows as $row)
                    <tr @class(['hover', 'bg-error/5' => $row['isExpired']])>
                        <td class="text-xs">
                            @if ($row['profileUrl'])
                                <a href="{{ $row['profileUrl'] }}" target="_blank" rel="noopener"
                                   class="font-mono text-primary hover:underline">{{ $row['petId'] }}</a>
                            @else
                                <span class="text-base-content/30">—</span>
                            @endif
                        </td>

                        <td class="text-sm font-medium">{{ $row['petName'] }}</td>

                        <td class="hidden text-xs md:table-cell">
                            <p>{{ $row['email'] }}</p>
                            @if ($row['emailSource'])
                                <p class="italic text-base-content/40">({{ $row['emailSource'] }})</p>
                            @endif
                        </td>

                        <td class="hidden text-xs sm:table-cell">{{ $row['expiresAt'] ?? 'N/D' }}</td>

                        <td>
                            @if ($row['isExpired'])
                                <span @class([
                                    'dui-badge dui-badge-sm whitespace-nowrap',
                                    'dui-badge-error' => $row['overWindow'],
                                    'dui-badge-warning' => ! $row['overWindow'],
                                ])>{{ $row['daysExpired'] }} días</span>
                            @else
                                <span class="text-base-content/30">—</span>
                            @endif
                        </td>

                        <td x-ref="reminder-{{ $row['post']->id }}">
                            @if ($row['reminderSentAt'])
                                <span class="dui-badge dui-badge-success dui-badge-sm">✓ Enviado</span>
                                <p class="text-xs text-base-content/50">{{ $row['reminderSentAt'] }}</p>
                            @else
                                <span class="dui-badge dui-badge-ghost dui-badge-sm">No enviado</span>
                            @endif
                        </td>

                        <td class="hidden xl:table-cell">
                            <span class="dui-badge dui-badge-info dui-badge-sm">{{ $row['heartbeats'] }}</span>
                        </td>

                        <td class="hidden text-xs xl:table-cell">
                            <x-last-heartbeat :post="$row['post']" />
                        </td>

                        <td class="hidden lg:table-cell">
                            <x-ui.post-status-badge :status="$row['status']" />
                        </td>

                        <td>
                            <div class="flex items-center justify-end gap-1">
                                @if ($row['canSend'])
                                    <button type="button"
                                            class="dui-btn dui-btn-primary dui-btn-xs"
                                            @disabled($row['alreadySent'])
                                            @click="send($event.target, @js($row['sendUrl']), @js($row['petName']), false, @js($row['post']->id))">
                                        {{ $row['alreadySent'] ? 'Enviado' : 'Enviar' }}
                                    </button>
                                @endif

                                @if ($row['alreadySent'] || ! $row['canSend'])
                                    <button type="button"
                                            class="dui-btn dui-btn-warning dui-btn-xs"
                                            @click="send($event.target, @js($row['sendUrl']), @js($row['petName']), true, @js($row['post']->id))">
                                        Forzar envío
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="10">
                            <x-dashboard.empty
                                icon="clock"
                                title="Sin publicaciones"
                                description="No se encontraron publicaciones con el filtro seleccionado." />
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@if ($posts->hasPages())
    <div>
        {{ $posts->links() }}
    </div>
@endif

@push('scripts')
    <script @cspNonce>
        document.addEventListener('alpine:init', () => {
            Alpine.data('expiryReminders', () => ({
                async send(button, url, petName, force, postId) {
                    const question = force
                        ? `¿Forzar el envío del recordatorio para "${petName}"? Se ignorarán las validaciones.`
                        : `¿Enviar recordatorio de expiración para "${petName}"?`;

                    if (!confirm(question)) {
                        return;
                    }

                    const original = button.textContent;
                    button.disabled = true;
                    button.textContent = 'Enviando…';

                    try {
                        const response = await fetch(url, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            },
                            body: JSON.stringify({ force }),
                        });

                        const data = await response.json();

                        if (!data.success) {
                            throw new Error(data.message);
                        }

                        this.markSent(postId, data.data.sent_at);
                        button.textContent = 'Enviado';
                        this.toast('success', data.message);
                    } catch (error) {
                        button.disabled = false;
                        button.textContent = original;
                        this.toast('error', error.message);
                    }
                },

                markSent(postId, sentAt) {
                    const cell = this.$refs[`reminder-${postId}`];

                    if (cell) {
                        cell.innerHTML = `<span class="dui-badge dui-badge-success dui-badge-sm">✓ Enviado</span>
                            <p class="text-xs text-base-content/50">${sentAt}</p>`;
                    }
                },

                toast(icon, title) {
                    if (window.Swal) {
                        window.Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon,
                            title,
                            showConfirmButton: false,
                            timer: 4000,
                            timerProgressBar: true,
                        });
                    }
                },
            }));
        });
    </script>
@endpush
