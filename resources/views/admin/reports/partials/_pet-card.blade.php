@php
    $post = match($pet['type']) {
        'lost' => \App\Models\LostPet::with('contact', 'location')->find($pet['post_id']),
        'found' => \App\Models\FoundPet::with('contact', 'location')->find($pet['post_id']),
        'reunited' => \App\Models\LostPet::with('contact', 'location')->find($pet['post_id']),
        default => null
    };
    $model = $post?->petable;
    $eventDate = match($pet['type']) {
        'lost' => $post->lost_at,
        'found' => $post->found_at,
        'reunited' => \Carbon\Carbon::parse($pet['reported_at']),
        default => null
    };
    $daysSince = $eventDate ? now()->diffInDays($eventDate) : null;
    $isActive = $post?->status === \App\Utils\Enums\PostStatus::ACTIVE->value && (!isset($post->expires_at) || now()->lt($post->expires_at));
@endphp

<div class="pet-entry border rounded p-2 text-sm flex gap-3 items-start" data-pet-id="{{ $pet['post_id'] }}">
    <div class="shrink-0">
        <img src="{{ $pet['thumbnail_url'] }}" alt="Foto de {{ $pet['pet_name'] }}" class="w-[60px] h-[60px] object-cover rounded border" />
    </div>

    <div class="space-y-1 flex-1">
        <div class="font-semibold">{{ $pet['post_title'] ?? 'Mascota' }} <strong>MMN:</strong> {{ $model->id ?? 'N/D' }}</div>

        <div><strong>Ingreso:</strong> {{ $pet['reported_at']?->format('d/m/Y') ?? 'N/D' }}</div>
        <div>
            <strong>
                {{
                    match($pet['type']) {
                        'lost' => 'Perdido el:',
                        'found' => 'Encontrado el:',
                        'reunited' => 'Reencuentro:',
                        default => 'Fecha:'
                    }
                }}
            </strong>
            {{ $eventDate?->format('d/m/Y') ?? 'N/D' }}
            @if($daysSince !== null)
                <span class="text-gray-600">({{ abs(intval($daysSince)) }} día{{ $daysSince === 1 ? '' : 's' }})</span>
            @endif
        </div>

        <div><strong>Ubicación:</strong> {{ $pet['location_city'] ?? 'N/D' }}, {{ $pet['location_state'] ?? 'N/D' }}</div>
        <div><strong>Contacto:</strong> {{ $pet['contact'] ?? 'N/D' }} ({{ $pet['mobile'] ?? 'N/D' }})</div>
        <div><strong>Activo:</strong> {{ $isActive ? 'Sí' : 'No' }}</div>
        <div>{{ $pet['post_description'] }}</div>

        @if(!empty($pet['comments']) && count($pet['comments']) > 0)
            <div class="text-xs text-gray-600 space-y-1 mt-1">
                <div><strong>Comentarios:</strong></div>
                @foreach($pet['comments'] as $comment)
                    <div>• {{ $comment['comment'] }} <span class="text-gray-400">({{ $comment['created_at'] . ' ' . $comment['username'] }})</span></div>
                @endforeach
            </div>
        @endif

        <button class="dui-btn dui-btn-info dui-btn-xs print:hidden">
            ➕ Añadir a impresión
        </button>
    </div>
</div>
