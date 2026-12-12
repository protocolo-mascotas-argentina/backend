<div
    x-data="{ sheet: false, share() {
        if (navigator.share) {
            navigator.share({ title: @js($title), text: @js(match($postType) { 'found' => $pet->name ? 'Ayudá a '.$pet->name.' a reencontrar a su familia en Misión Mascota' : 'Ayudá a esta mascota a reencontrar a su familia en Misión Mascota', 'seen' => 'Vieron a esta mascota. ¿La reconocés? Ayudá a encontrar a su familia en Misión Mascota', default => 'Ayudá a encontrar a '.$pet->name.' en Misión Mascota' }), url: @js(route('pet.profile', $pet)) }).catch(() => {});
        } else {
            this.sheet = true;
        }
    }, copy() {
        navigator.clipboard.writeText(@js(route('pet.profile', $pet)));
        window.Swal ? window.Swal.fire({ icon: 'success', title: 'Enlace copiado', timer: 1500, showConfirmButton: false }) : alert('Enlace copiado');
        this.sheet = false;
    } }"
>
    {{-- Bottom sheet (secondary actions) --}}
    <div x-show="sheet" x-cloak class="fixed inset-0 z-40" @keydown.escape.window="sheet = false">
        <div class="absolute inset-0 bg-black/40" @click="sheet = false"></div>
        <div
            x-show="sheet"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="translate-y-full"
            x-transition:enter-end="translate-y-0"
            class="absolute inset-x-0 bottom-0 rounded-t-2xl bg-base-100 p-4 pb-8"
        >
            <div class="mx-auto mb-4 h-1 w-10 rounded-full bg-base-300"></div>
            <button @click="copy()" class="flex w-full items-center gap-3 py-3 text-base-content">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 0 1 1.242 7.244l-4.5 4.5a4.5 4.5 0 0 1-6.364-6.364l1.757-1.757m13.35-.622 1.757-1.757a4.5 4.5 0 0 0-6.364-6.364l-4.5 4.5a4.5 4.5 0 0 0 1.242 7.244" /></svg>
                Copiar enlace
            </button>
        </div>
    </div>

    {{-- Sticky bar --}}
    {{-- Mobile-only quick actions; on lg the side rail and contact card cover the same ground. --}}
    <nav class="fixed inset-x-0 bottom-0 z-30 border-t border-base-300 bg-base-100/95 backdrop-blur lg:hidden">
        <p class="-mb-0.5 pt-1.5 text-center text-[11px] font-medium text-base-content/50">Caso MMN{{ $pet->id }}</p>
        <div class="mx-auto max-w-xl grid grid-cols-3 gap-1 px-3 pb-2 pt-1">
            {{-- La familia no se contacta a sí misma: ese lugar lo ocupa el cierre del caso. --}}
            @if($canReportReunion ?? false)
                <a href="{{ route('pet.action.reunited.create', $pet) }}"
                   aria-label="Avisar el reencuentro"
                   class="flex flex-col items-center gap-0.5 py-1.5 text-base-content/70">
                    <svg class="h-6 w-6 text-pink-500" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12Z" /></svg>
                    <span class="text-[11px] font-medium">Avisar</span>
                </a>
            @else
                <a href="{{ $whatsAppLink }}" target="_blank" rel="noopener"
                   class="flex flex-col items-center gap-0.5 py-1.5 text-success">
                    <svg class="h-6 w-6" fill="currentColor" viewBox="0 0 24 24"><path d="M.057 24l1.687-6.163a11.867 11.867 0 0 1-1.587-5.945C.16 5.335 5.495 0 12.05 0a11.817 11.817 0 0 1 8.413 3.488 11.824 11.824 0 0 1 3.48 8.414c-.003 6.557-5.338 11.892-11.893 11.892a11.9 11.9 0 0 1-5.688-1.448L.057 24zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884a9.86 9.86 0 0 0 1.512 5.26l-.999 3.648 3.976-1.607z"/></svg>
                    <span class="text-[11px] font-medium">Contactar</span>
                </a>
            @endif
            <a href="#contacto"
               class="flex flex-col items-center gap-0.5 py-1.5 text-base-content/70">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" /></svg>
                <span class="text-[11px] font-medium">{{ $postType === 'lost' ? 'Vi a '.\Illuminate\Support\Str::limit($pet->name, 8, '') : '¿La conocés?' }}</span>
            </a>
            <button @click="share()"
               class="flex flex-col items-center gap-0.5 py-1.5 text-base-content/70">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M7.217 10.907a2.25 2.25 0 1 0 0 2.186m0-2.186c.18.324.283.696.283 1.093s-.103.77-.283 1.093m0-2.186 9.566-5.314m-9.566 7.5 9.566 5.314m0 0a2.25 2.25 0 1 0 3.935 2.186 2.25 2.25 0 0 0-3.935-2.186Zm0-12.814a2.25 2.25 0 1 0 3.933-2.185 2.25 2.25 0 0 0-3.933 2.185Z" /></svg>
                <span class="text-[11px] font-medium">Compartir</span>
            </button>
        </div>
    </nav>
</div>
