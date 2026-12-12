{{-- Historia del caso. Los eventos son tipados: el texto vive en el enum. --}}
<ol class="flex flex-col gap-3">
    @forelse ($matchCase->events->sortByDesc('created_at') as $event)
        <li class="flex gap-3">
            <span class="text-lg leading-6">{{ $event->type->icon() }}</span>
            <div class="min-w-0">
                <p class="text-sm">{{ $event->summary() }}</p>
                <p class="text-xs text-base-content/50">{{ $event->created_at?->format('d/m/Y H:i') }}</p>
            </div>
        </li>
    @empty
        <li class="text-sm text-base-content/60">Todavía no hay movimientos.</li>
    @endforelse
</ol>
