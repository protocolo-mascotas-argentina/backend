<x-dashboard.panel title="Programar estos casos" subtitle="Salen en este orden, cada uno en el próximo horario libre. Los ya publicados o cerrados quedan sin marcar: marcalos para programarlos igual.">
    <form action="{{ route('admin.instagram.schedule.batch') }}" method="POST" class="flex flex-col gap-3" data-instagram-batch-review>
        @csrf
        <div class="overflow-x-auto">
            <table class="dui-table dui-table-sm">
                <thead>
                    <tr>
                        <th><span class="sr-only">Programar</span></th>
                        <th>Caso</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($batch as $row)
                        <tr data-batch-state="{{ $row['state'] }}">
                            <td>
                                @if ($row['state'] === 'ok' || $row['state'] === 'warning')
                                    <input type="checkbox" name="references[]" value="{{ $row['reference'] }}" @checked($row['state'] === 'ok') class="dui-checkbox dui-checkbox-sm" aria-label="Programar {{ $row['reference'] }}">
                                @endif
                                @if ($row['state'] === 'warning')
                                    <input type="hidden" name="force[]" value="{{ $row['reference'] }}">
                                @endif
                            </td>
                            <td>
                                <span class="font-semibold">{{ $row['reference'] }}</span>
                                @if ($row['post'])
                                    <p class="text-xs text-base-content/60">{{ $row['post']->kind()->label() }}{{ $row['post']->petable->name ? ' · '.$row['post']->petable->name : '' }}</p>
                                @endif
                            </td>
                            <td class="text-sm">
                                @if ($row['state'] === 'ok')
                                    <span class="dui-badge dui-badge-success dui-badge-sm">Listo</span>
                                @elseif ($row['state'] === 'warning')
                                    <span class="dui-badge dui-badge-warning dui-badge-sm">Hay que forzarlo</span>
                                @elseif ($row['state'] === 'scheduled')
                                    <span class="dui-badge dui-badge-info dui-badge-sm">Ya programado</span>
                                @else
                                    <span class="dui-badge dui-badge-error dui-badge-sm">No puede salir</span>
                                @endif
                                @foreach ($row['notes'] as $note)
                                    <p class="text-xs text-base-content/70">{{ $note }}</p>
                                @endforeach
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <p class="text-xs text-base-content/60">
            Se usa el texto sugerido y todas las fotos públicas; podés editar cada uno desde la cola.
            @if ($nextSlot)
                El primero sale el {{ $nextSlot->format('d/m H:i') }}.
            @endif
        </p>
        <div class="flex flex-wrap gap-2">
            <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm">Programar los marcados</button>
            <a href="{{ route('admin.instagram.index') }}" class="dui-btn dui-btn-ghost dui-btn-sm">Cancelar</a>
        </div>
    </form>
</x-dashboard.panel>
