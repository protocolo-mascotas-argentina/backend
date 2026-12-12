@if ($reviewList->isAlive())
    <x-dashboard.panel id="familias" class="scroll-mt-16" title="Familias" subtitle="Sólo las familias de las publicaciones de la lista. Cada una ve únicamente sus pares.">
        <x-slot:action>
            @if ($audience->isNotEmpty())
                <form method="POST" action="{{ route('admin.review-lists.send-all', $reviewList) }}" data-ajax>
                    @csrf
                    <button type="submit" class="dui-btn dui-btn-sm dui-btn-primary">Enviar a todas</button>
                </form>
            @endif
        </x-slot:action>

        <div class="overflow-x-auto">
            <table class="dui-table dui-table-sm">
                <thead>
                    <tr>
                        <th>Publicación</th>
                        <th>Familia</th>
                        <th>Pares</th>
                        <th>Envíos</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($audience as $member)
                        <tr>
                            <td>
                                <span class="dui-badge dui-badge-ghost dui-badge-sm">{{ $member['sideLabel'] }}</span>
                                <span class="font-mono text-xs">{{ $member['post']->petable?->reference() }}</span>
                            </td>
                            <td class="text-sm">
                                {{ $member['post']->contact?->fullname ?: $member['post']->user?->name ?: '—' }}
                                @unless ($member['post']->contact?->email ?: $member['post']->user?->email)
                                    <span class="dui-badge dui-badge-warning dui-badge-xs">sin correo</span>
                                @endunless
                            </td>
                            <td>{{ $member['entries'] }}</td>
                            <td class="text-xs">
                                @if ($member['recipient']?->last_sent_at)
                                    {{ $member['recipient']->sends_count }} · último {{ $member['recipient']->last_sent_at->format('d/m H:i') }}
                                @else
                                    —
                                @endif
                                @if ($member['recipient']?->last_seen_at)
                                    <div class="text-success">la abrió {{ $member['recipient']->last_seen_at->diffForHumans() }}</div>
                                @endif
                            </td>
                            <td class="flex flex-wrap justify-end gap-1">
                                <form method="POST" action="{{ route('admin.review-lists.send', $reviewList) }}" data-ajax>
                                    @csrf
                                    <input type="hidden" name="side" value="{{ $member['side'] }}">
                                    <input type="hidden" name="post_id" value="{{ $member['post']->id }}">
                                    <button type="submit" class="dui-btn dui-btn-xs dui-btn-primary">{{ $member['recipient']?->last_sent_at ? 'Reenviar' : 'Enviar' }}</button>
                                </form>
                                <form method="POST" action="{{ route('admin.review-lists.link', $reviewList) }}" data-ajax>
                                    @csrf
                                    <input type="hidden" name="side" value="{{ $member['side'] }}">
                                    <input type="hidden" name="post_id" value="{{ $member['post']->id }}">
                                    <button type="submit" class="dui-btn dui-btn-xs dui-btn-outline">Copiar enlace</button>
                                </form>
                                @if ($member['recipient'])
                                    <a href="{{ route('review-lists.recipient.show', [$reviewList, $member['recipient']]) }}" target="_blank" class="dui-btn dui-btn-xs dui-btn-ghost">Vista previa</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-sm text-base-content/60">Agregá pares para ver a qué familias enviar la lista.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-dashboard.panel>
@endif
