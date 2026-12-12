@if($canView)
    <section id="actividad" data-nav="Actividad" class="post-card">
        <x-pet.collapsible-section
            title="Registro de actividad"
            :defaultOpen="false"
            :count="$activities->count()">
            <x-slot:icon>
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
            </x-slot:icon>

            @forelse($activities as $activity)
                <div class="flex gap-3 py-3 @if(! $loop->last) border-b border-base-300 @endif">
                    <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full bg-secondary"></span>
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-base-content">{{ $activity->description }}</p>
                        <p class="mt-0.5 text-xs text-base-content/60">
                            {{ $activity->created_at->translatedFormat('d M Y · H:i') }}
                            · por <span class="font-semibold text-base-content/80">{{ $activity->causer?->username ?? 'Invitado' }}</span>
                        </p>
                    </div>
                </div>
            @empty
                <p class="py-6 text-center text-sm text-base-content/60">No hay actividad registrada aún.</p>
            @endforelse
        </x-pet.collapsible-section>
    </section>
@endif
