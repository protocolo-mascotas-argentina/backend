<section
    id="compartir"
    data-nav="Compartir"
    class="post-card dui-card border border-base-300 bg-base-100 p-4"
    x-data="{ copy() {
        navigator.clipboard.writeText(@js($url));
        window.Swal
            ? window.Swal.fire({ icon: 'success', title: 'Enlace copiado', timer: 1500, showConfirmButton: false })
            : alert('Enlace copiado');
    } }"
>
    <x-pet.v2.heading
        title="Compartir"
        subtitle="Cuanto más se comparte, más rápido puede aparecer. Difundí en tus redes." />

    <div class="mt-4 grid grid-cols-3 gap-2 sm:grid-cols-6">
        <a href="{{ $whatsapp }}" target="_blank" rel="nofollow noopener noreferrer" aria-label="Compartir por WhatsApp"
           class="flex flex-col items-center gap-1.5 rounded-xl bg-base-200 py-3 text-base-content/70 transition hover:bg-base-300">
            <span class="flex h-9 w-9 items-center justify-center rounded-full bg-[#25D366] text-white">
                <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24"><path d="M.057 24l1.687-6.163a11.867 11.867 0 0 1-1.587-5.945C.16 5.335 5.495 0 12.05 0a11.817 11.817 0 0 1 8.413 3.488 11.824 11.824 0 0 1 3.48 8.414c-.003 6.557-5.338 11.892-11.893 11.892a11.9 11.9 0 0 1-5.688-1.448L.057 24zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884a9.86 9.86 0 0 0 1.512 5.26l-.999 3.648 3.976-1.607z"/></svg>
            </span>
            <span class="text-[11px] font-medium">WhatsApp</span>
        </a>

        <a href="{{ $telegram }}" target="_blank" rel="nofollow noopener noreferrer" aria-label="Compartir por Telegram"
           class="flex flex-col items-center gap-1.5 rounded-xl bg-base-200 py-3 text-base-content/70 transition hover:bg-base-300">
            <span class="flex h-9 w-9 items-center justify-center rounded-full bg-[#26A5E4] text-white">
                <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24"><path d="M11.944 0A12 12 0 0 0 0 12a12 12 0 0 0 12 12 12 12 0 0 0 12-12A12 12 0 0 0 12 0a12 12 0 0 0-.056 0zm4.962 7.224c.1-.002.321.023.465.14a.506.506 0 0 1 .171.325c.016.093.036.306.02.472-.18 1.898-.962 6.502-1.36 8.627-.168.9-.499 1.201-.82 1.23-.696.065-1.225-.46-1.9-.902-1.056-.693-1.653-1.124-2.678-1.8-1.185-.78-.417-1.21.258-1.91.177-.184 3.247-2.977 3.307-3.23.007-.032.014-.15-.056-.212s-.174-.041-.249-.024c-.106.024-1.793 1.14-5.061 3.345-.48.33-.913.49-1.302.48-.428-.008-1.252-.241-1.865-.44-.752-.245-1.349-.374-1.297-.789.027-.216.325-.437.893-.663 3.498-1.524 5.83-2.529 6.998-3.014 3.332-1.386 4.025-1.627 4.476-1.635z"/></svg>
            </span>
            <span class="text-[11px] font-medium">Telegram</span>
        </a>

        <a href="{{ $facebook }}" target="_blank" rel="nofollow noopener noreferrer" aria-label="Compartir en Facebook"
           class="flex flex-col items-center gap-1.5 rounded-xl bg-base-200 py-3 text-base-content/70 transition hover:bg-base-300">
            <span class="flex h-9 w-9 items-center justify-center rounded-full bg-[#1877F2] text-white">
                <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073z"/></svg>
            </span>
            <span class="text-[11px] font-medium">Facebook</span>
        </a>

        <a href="{{ $twitter }}" target="_blank" rel="nofollow noopener noreferrer" aria-label="Compartir en X"
           class="flex flex-col items-center gap-1.5 rounded-xl bg-base-200 py-3 text-base-content/70 transition hover:bg-base-300">
            <span class="flex h-9 w-9 items-center justify-center rounded-full bg-neutral text-neutral-content">
                <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24"><path d="M18.244 2.25h3.308l-7.227 8.26 8.502 11.24H16.17l-5.214-6.817L4.99 21.75H1.68l7.73-8.835L1.254 2.25H8.08l4.713 6.231zm-1.161 17.52h1.833L7.084 4.126H5.117z"/></svg>
            </span>
            <span class="text-[11px] font-medium">X</span>
        </a>

        <a href="{{ $email }}" aria-label="Compartir por email"
           class="flex flex-col items-center gap-1.5 rounded-xl bg-base-200 py-3 text-base-content/70 transition hover:bg-base-300">
            <span class="flex h-9 w-9 items-center justify-center rounded-full bg-base-content/60 text-base-100">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" /></svg>
            </span>
            <span class="text-[11px] font-medium">Email</span>
        </a>

        <button type="button" @click="copy()" aria-label="Copiar enlace"
                class="flex flex-col items-center gap-1.5 rounded-xl bg-base-200 py-3 text-base-content/70 transition hover:bg-base-300">
            <span class="flex h-9 w-9 items-center justify-center rounded-full bg-secondary text-secondary-content">
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 0 1 1.242 7.244l-4.5 4.5a4.5 4.5 0 0 1-6.364-6.364l1.757-1.757m13.35-.622 1.757-1.757a4.5 4.5 0 0 0-6.364-6.364l-4.5 4.5a4.5 4.5 0 0 0 1.242 7.244" /></svg>
            </span>
            <span class="text-[11px] font-medium">Copiar</span>
        </button>
    </div>
</section>
