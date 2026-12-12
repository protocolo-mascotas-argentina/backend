@if ($hasGroups())
    <section id="grupos" data-nav="Grupos" class="post-card dui-card border border-base-300 bg-base-100 p-4">
        <x-pet.v2.heading
            title="Grupos de la zona"
            subtitle="Comunidades donde también conviene difundir el caso. Salís de Misión Mascota.">
            <x-slot:icon>
                <x-social-group.icon class="h-5 w-5 shrink-0 text-base-content/70" />
            </x-slot:icon>
        </x-pet.v2.heading>

        <div class="mt-4 flex flex-col gap-3">
            @foreach ($groups as $group)
                <a href="{{ $group->url }}" target="_blank" rel="noopener noreferrer"
                    class="flex items-start justify-between gap-3 rounded-lg border border-base-300 p-3 transition hover:border-primary hover:bg-base-200">
                    <div class="min-w-0">
                        <span class="block truncate font-medium text-base-content">{{ $group->name }}</span>
                        <div class="mt-1 flex flex-wrap items-center gap-2">
                            <span class="dui-badge dui-badge-ghost dui-badge-sm">{{ $group->platform->label() }}</span>
                            @if ($group->area_label)
                                <span class="text-xs text-base-content/60">{{ $group->area_label }}</span>
                            @endif
                            <x-social-group.rating :rating="$group->rating" />
                        </div>
                        @if ($group->description)
                            <p class="mt-1 line-clamp-2 text-sm text-base-content/70">{{ $group->description }}</p>
                        @endif
                    </div>
                    <svg class="mt-1 h-5 w-5 shrink-0 text-base-content/40" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25" />
                    </svg>
                </a>
            @endforeach
        </div>

        <p class="mt-3 text-xs text-base-content/50">
            Son grupos de terceros: no los administramos ni respondemos por su contenido.
        </p>
    </section>
@endif
