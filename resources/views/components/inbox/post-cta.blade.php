<div class="flex flex-col gap-2" data-inbox-cta="{{ $state }}">
    @switch($state)
        @case('guest')
            <a href="{{ route('inbox.compose', $pet) }}" class="dui-btn dui-btn-info w-full">
                Iniciá sesión para escribirle a la familia
            </a>
            <p class="text-center text-xs text-base-content/60">Le escribís por la bandeja privada, sin mostrar tus datos de contacto.</p>
            @break

        @case('owner')
            <a href="{{ route('inbox.index') }}" class="dui-btn dui-btn-outline w-full">
                {{ $threadCount > 0 ? "Ver tus mensajes ({$threadCount})" : 'Ir a tu bandeja de mensajes' }}
            </a>
            <p class="text-center text-xs text-base-content/60">Quienes vean tu publicación pueden escribirte sin conocer tus datos de contacto.</p>
            @break

        @case('existing')
            <a href="{{ route('inbox.show', $existing) }}" class="dui-btn dui-btn-info w-full">Ver tu conversación con la familia</a>
            @break

        @case('blocked')
            <p class="rounded-lg bg-base-200 px-3 py-2 text-center text-sm text-base-content/60">{{ $blocker }}</p>
            @break

        @default
            <a href="{{ route('inbox.compose', $pet) }}" class="dui-btn dui-btn-info w-full">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
                </svg>
                Escribile a la familia
            </a>
            <p class="text-center text-xs text-base-content/60">Mensaje privado: ninguno ve los datos de contacto del otro.</p>
    @endswitch
</div>
