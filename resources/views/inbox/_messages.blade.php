@foreach ($messages as $message)
    @if ($message->isAuthoredBy($viewer))
        <div class="flex justify-end" data-message-id="{{ $message->id }}">
            <div class="max-w-[85%] sm:max-w-[70%]">
                <div class="whitespace-pre-line break-words rounded-2xl rounded-br-sm bg-orange-500 px-4 py-2 text-sm text-white">{{ $message->body }}</div>
                <p class="mt-1 text-right text-[11px] text-base-content/50" title="{{ $message->created_at }}">{{ $message->created_at->diffForHumans() }}</p>
            </div>
        </div>
    @else
        <div class="flex justify-start" data-message-id="{{ $message->id }}">
            <div class="max-w-[85%] sm:max-w-[70%]">
                <p class="mb-1 text-xs font-medium text-base-content/70">
                    {{ $message->authorNameFor($viewer, $conversation) }}
                    @unless ($message->sent_as_staff)
                        <x-reputation.badge :user="$message->user" />
                    @endunless
                    @if ($message->instagram && $conversation->isLegacy())
                        <span class="font-normal text-base-content/50">· {{ $message->instagram }}</span>
                    @endif
                </p>

                @if ($message->mentionsMoney())
                    <div class="mb-1 rounded-lg border border-warning/40 bg-warning/10 px-3 py-2 text-xs text-base-content" data-risk-warning>
                        ⚠ Este mensaje habla de dinero. Nunca transfieras ni pagues una recompensa antes de ver a la mascota en persona.
                    </div>
                @elseif ($message->hasUnverifiedLinks())
                    <div class="mb-1 rounded-lg border border-warning/40 bg-warning/10 px-3 py-2 text-xs text-base-content" data-risk-warning>
                        ⚠ Este mensaje contiene enlaces no verificados. No ingreses tus datos en sitios desconocidos.
                    </div>
                @endif

                <div class="whitespace-pre-line break-words rounded-2xl rounded-bl-sm bg-base-200 px-4 py-2 text-sm text-base-content">{{ $message->body }}</div>

                <div class="mt-1 flex items-center gap-3 text-[11px] text-base-content/50">
                    <span title="{{ $message->created_at }}">{{ $message->created_at->diffForHumans() }}</span>

                    @if (! $message->sent_as_staff && ! $conversation->isLegacy())
                        <details class="relative">
                            <summary class="cursor-pointer list-none hover:text-error hover:underline">Reportar</summary>
                            <form method="POST" action="{{ route('inbox.report', $message) }}"
                                  class="absolute left-0 z-10 mt-1 flex w-64 flex-col gap-2 rounded-box border border-base-300 bg-base-100 p-3 shadow-lg">
                                @csrf
                                <label class="text-xs text-base-content/70" for="report-reason-{{ $message->id }}">¿Qué pasó? (opcional)</label>
                                <textarea id="report-reason-{{ $message->id }}" name="reason" rows="2" maxlength="500"
                                          class="dui-textarea dui-textarea-bordered dui-textarea-sm w-full"></textarea>
                                <button type="submit" class="dui-btn dui-btn-error dui-btn-xs">Reportar al equipo</button>
                            </form>
                        </details>
                    @endif
                </div>
            </div>
        </div>
    @endif
@endforeach
