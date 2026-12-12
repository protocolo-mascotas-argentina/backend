<section id="repaso" class="post-card dui-card border border-base-300 bg-base-100 p-4">
    <x-pet.v2.heading
        title="Repasado caso por caso"
        subtitle="Revisaron, uno por uno, todos los casos que la plataforma cruzó con esta búsqueda.">
        <x-slot:icon>
            <svg class="h-5 w-5 text-success" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" /></svg>
        </x-slot:icon>
        <x-slot:trailing>
            <span class="dui-badge dui-badge-sm dui-badge-ghost font-semibold">{{ $completions->count() }}</span>
        </x-slot:trailing>
    </x-pet.v2.heading>

    <ul class="mt-3 flex flex-col gap-2">
        @foreach($completions as $completion)
            <li class="flex items-center gap-2 text-sm">
                <x-user-avatar :user="$completion->user" :size="28" />
                <span class="dui-badge dui-badge-xs {{ $completion->is_owner ? 'dui-badge-primary' : 'dui-badge-ghost' }}">{{ $completion->roleLabel() }}</span>
                <span class="ms-auto text-xs text-base-content/60">{{ $completion->cases_count }} casos · {{ $completion->completed_at->translatedFormat('j M') }}</span>
            </li>
        @endforeach
    </ul>
</section>
