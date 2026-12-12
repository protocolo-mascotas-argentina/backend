@extends('inbox._shell')

@section('thread')
    <div class="flex flex-1 flex-col items-center justify-center gap-3 p-10 text-center">
        <span class="flex h-14 w-14 items-center justify-center rounded-full bg-base-200 text-base-content/50">
            <svg class="h-7 w-7" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
            </svg>
        </span>
        <p class="text-sm text-base-content/70">Elegí una conversación para leerla.</p>
        <p class="max-w-sm text-xs text-base-content/50">
            Nunca transfieras dinero ni pagues una recompensa antes de ver a la mascota en persona.
        </p>
    </div>
@endsection
