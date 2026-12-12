@if ($searches->isNotEmpty())
    <div class="dui-card border border-base-300 bg-base-100 p-4">
        <div class="mb-3 flex items-center justify-between gap-3">
            <h2 class="text-lg font-bold text-base-content">Últimas búsquedas</h2>
            <a href="{{ route('admin.social-groups.candidates.index', request()->query()) }}"
                class="dui-btn dui-btn-ghost dui-btn-xs">Actualizar</a>
        </div>

        <div class="overflow-x-auto">
            <table class="dui-table dui-table-sm">
                <thead>
                    <tr>
                        <th>Zona</th>
                        <th>Caso</th>
                        <th>Estado</th>
                        <th>Encontrados</th>
                        <th>Pedida</th>
                        <th>Por</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($searches as $search)
                        <tr>
                            <td class="text-base-content">{{ $search->label() }}</td>
                            <td class="text-base-content/70">
                                @if ($search->pet)
                                    <a href="{{ route('pet.profile', $search->pet) }}" target="_blank" rel="noopener"
                                        class="text-info hover:underline">MMN{{ $search->pet->id }}</a>
                                @else
                                    —
                                @endif
                            </td>
                            <td>
                                <span class="dui-badge dui-badge-sm {{ $search->status->badgeClass() }}">
                                    {{ $search->status->label() }}
                                </span>
                                @if ($search->error)
                                    <span class="block max-w-xs truncate text-xs text-error" title="{{ $search->error }}">
                                        {{ $search->error }}
                                    </span>
                                @endif
                            </td>
                            <td class="text-base-content/70">{{ $search->candidates_found }}</td>
                            <td class="text-base-content/70">{{ $search->created_at?->format('d/m/Y H:i') }}</td>
                            <td class="text-base-content/70">{{ $search->triggerer?->name ?? '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
