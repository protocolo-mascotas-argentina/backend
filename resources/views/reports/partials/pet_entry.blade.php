<div class="pet" style="display: flex; gap: 16px; border-bottom: 1px solid #ddd; padding: 12px 0; flex-wrap: wrap;">
    @if ($pet->thumbnail_url)
        <div style="flex-shrink: 0;">
            <img src="{{ $pet->thumbnail_url }}" alt="Foto de {{ $pet->pet_name }}" style="height: 80px; width: 80px; object-fit: cover; border-radius: 6px;">
        </div>
    @endif

    <div style="flex: 1; min-width: 0;">
        <h4 style="margin: 0 0 6px; font-size: 16px; word-wrap: break-word; display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
            <span>{{ $pet->getPostTitle() }}</span>
            <a href="{{ route('pet.profile', ['pet' => $pet->petable_id]) }}" target="_blank" style="font-size: 12px; color: #6366f1; text-decoration: none; white-space: nowrap; font-weight: normal;">
                🔗 Ver ficha
            </a>
        </h4>

        <p style="margin: 0 0 8px 0; font-size: 13px; display: flex; gap: 6px; flex-wrap: wrap; align-items: center;">
            <span style="display: inline-block; background-color: {{ $pet->status_color }}; color: white; padding: 3px 10px; border-radius: 12px; font-size: 12px; font-weight: 600;">
                {{ $pet->status_badge }} {{ $pet->status_label }}
            </span>
            @if ($pet->is_new_case)
                <span style="display: inline-block; background-color: #059669; color: white; padding: 3px 10px; border-radius: 12px; font-size: 12px; font-weight: 600; border: 2px solid #10b981;">
                    ⭐ INGRESO ESTA SEMANA
                </span>
            @endif
        </p>

        <p style="margin: 0; font-size: 13px;"><strong>🆔 </strong> {{ $pet->report_code }}</p>
        <p style="margin: 0; font-size: 14px; word-wrap: break-word;"><strong>📍 Zona</strong> {{ $pet->location->friendly_area ?? 'N/D' }}</p>
        <p style="margin: 0; font-size: 14px;"><strong>📅 Fecha</strong> {{ $pet->event_date?->format('d/m/Y') ?? 'N/D' }}</p>
        <p style="margin: 0; font-size: 14px; word-wrap: break-word;"><strong>👤 Usuario</strong> {{ $pet->user->username ?? 'Anónimo' }}</p>

        @if (!$pet->comments->isEmpty())
            <div class="comments" style="margin-top: 8px; background-color: #fef3c7; padding: 8px; border-radius: 4px; border-left: 3px solid #f59e0b;">
                <strong style="color: #92400e;">💬 Comentarios de esta semana ({{ $pet->comments->count() }}):</strong>
                @foreach ($pet->comments as $comment)
                    <div class="comment" style="margin-top: 4px; padding-left: 8px;">
                        <strong>{{ $comment->commentator->username ?? 'Anónimo' }}</strong>
                        <span style="color: #6b7280; font-size: 12px;">({{ \Carbon\Carbon::parse($comment->created_at)->format('d/m/Y H:i') }})</span>
                        <br>
                        <span style="color: #374151;">{{ $comment->comment }}</span>
                    </div>
                @endforeach
            </div>
        @endif

        @if (!$pet->activities->isEmpty())
            <div class="activities" style="margin-top: 8px; background-color: #dbeafe; padding: 8px; border-radius: 4px; border-left: 3px solid #3b82f6;">
                <strong style="color: #1e40af;">📋 Actividad de esta semana ({{ $pet->activities->count() }}):</strong>
                @foreach ($pet->activities as $activity)
                    <div class="activity" style="margin-top: 4px; padding-left: 8px; {{ $activity->is_entry ?? false ? 'font-weight: bold; color: #1d4ed8;' : 'color: #374151;' }}">
                        {{ $activity->description }}
                        <span style="color: #6b7280; font-size: 12px;">({{ \Carbon\Carbon::parse($activity->created_at)->format('d/m/Y H:i') }})</span>
                    </div>
                @endforeach
            </div>
        @endif

        @if (!empty($pet->is_reunited) && !empty($pet->reunited_story))
            <div class="reunited-story" style="margin-top: 8px; background-color: #d1fae5; padding: 10px; border-radius: 4px; border-left: 3px solid #10b981;">
                <strong style="color: #065f46;">💚 Historia del reencuentro:</strong>
                <p style="color: #064e3b; margin-top: 4px; line-height: 1.5;">{{ $pet->reunited_story }}</p>
                @if (!empty($pet->reunited_at))
                    <p style="color: #059669; font-size: 12px; margin-top: 4px;">
                        📅 Fecha de reencuentro: {{ \Carbon\Carbon::parse($pet->reunited_at)->format('d/m/Y') }}
                    </p>
                @endif
                @if (!empty($pet->reunited_lost_id) && !empty($pet->reunited_found_id))
                    <p style="color: #059669; font-size: 12px; margin-top: 2px;">
                        🔗 Vinculado: Perdido #{{ $pet->reunited_lost_id }} ↔️ Encontrado #{{ $pet->reunited_found_id }}
                    </p>
                @endif
            </div>
        @endif

        @if ($pet->comments->isEmpty() && $pet->activities->isEmpty() && empty($pet->is_reunited))
            <p style="font-style: italic; color: #9ca3af; margin-top: 8px; font-size: 13px;">Sin comentarios o actividad esta semana</p>
        @endif
    </div>
</div>
