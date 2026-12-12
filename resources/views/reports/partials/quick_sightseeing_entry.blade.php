<div class="pet" style="display: flex; gap: 16px; border-bottom: 1px solid #ddd; padding: 12px 0; flex-wrap: wrap;">
    @if ($sighting->photo_url)
        <div style="flex-shrink: 0;">
            <img src="{{ $sighting->photo_url }}" alt="Foto de avistamiento" style="height: 80px; width: 80px; object-fit: cover; border-radius: 6px;">
        </div>
    @endif

    <div style="flex: 1; min-width: 0;">
        <h4 style="margin: 0 0 6px; font-size: 16px; word-wrap: break-word; display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
            <span>📱 Avistamiento Rápido #{{ $sighting->id }}</span>
        </h4>

        <p style="margin: 0 0 8px 0; font-size: 13px; display: flex; gap: 6px; flex-wrap: wrap; align-items: center;">
            <span style="display: inline-block; background-color: #8b5cf6; color: white; padding: 3px 10px; border-radius: 12px; font-size: 12px; font-weight: 600;">
                ⚡ Avistamiento Rápido
            </span>
            @if ($sighting->is_linked)
                <span style="display: inline-block; background-color: #0284c7; color: white; padding: 3px 10px; border-radius: 12px; font-size: 12px; font-weight: 600;">
                    🔗 Vinculado
                </span>
            @endif
            @if ($sighting->is_new_case)
                <span style="display: inline-block; background-color: #059669; color: white; padding: 3px 10px; border-radius: 12px; font-size: 12px; font-weight: 600; border: 2px solid #10b981;">
                    ⭐ INGRESO ESTA SEMANA
                </span>
            @endif
        </p>

        <p style="margin: 0; font-size: 13px;"><strong>🆔 </strong> {{ $sighting->report_code }}</p>
        <p style="margin: 0; font-size: 14px; word-wrap: break-word;"><strong>📍 Ubicación</strong> {{ $sighting->location_string }}</p>
        <p style="margin: 0; font-size: 14px;"><strong>📅 Fecha</strong> {{ $sighting->event_date?->format('d/m/Y') ?? 'N/D' }}</p>
        <p style="margin: 0; font-size: 14px; word-wrap: break-word;"><strong>👤 Usuario</strong> {{ $sighting->user->username ?? 'Anónimo' }}</p>

        @if ($sighting->description)
            <p style="margin: 8px 0 0 0; font-size: 14px; word-wrap: break-word;"><strong>📝 Descripción:</strong> {{ $sighting->description }}</p>
        @endif

        @if (!$sighting->activities->isEmpty())
            <div class="activities" style="margin-top: 8px; background-color: #dbeafe; padding: 8px; border-radius: 4px; border-left: 3px solid #3b82f6;">
                <strong style="color: #1e40af;">📋 Actividad de esta semana ({{ $sighting->activities->count() }}):</strong>
                @foreach ($sighting->activities as $activity)
                    <div class="activity" style="margin-top: 4px; padding-left: 8px; {{ $activity->is_entry ?? false ? 'font-weight: bold; color: #1d4ed8;' : 'color: #374151;' }}">
                        {{ $activity->description }}
                        <span style="color: #6b7280; font-size: 12px;">({{ \Carbon\Carbon::parse($activity->created_at)->format('d/m/Y H:i') }})</span>
                    </div>
                @endforeach
            </div>
        @endif

        @if ($sighting->activities->isEmpty())
            <p style="font-style: italic; color: #9ca3af; margin-top: 8px; font-size: 13px;">Sin actividad esta semana</p>
        @endif
    </div>
</div>
