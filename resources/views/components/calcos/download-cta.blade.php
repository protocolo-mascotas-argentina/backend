@props(['access'])

<div {{ $attributes->merge(['class' => 'flex flex-col gap-2']) }}>
    @switch($access->state)
        @case(\App\Enums\CalcoAccessState::Guest)
            <a href="{{ route('store.calcos.print.request') }}"
               class="inline-flex items-center justify-center gap-2 rounded-xl bg-sky-700 px-6 py-3 font-semibold text-white shadow-sm transition hover:bg-sky-800 dark:bg-sky-500 dark:text-sky-950 dark:hover:bg-sky-400">
                Iniciá sesión para solicitar los archivos
            </a>
            <p class="text-sm text-gray-500 dark:text-gray-400">Los archivos se entregan a personas registradas, con acceso aprobado.</p>
            @break
        @case(\App\Enums\CalcoAccessState::Blocked)
            <p class="max-w-md text-sm text-gray-500 dark:text-gray-400">Tu cuenta no puede pedir los archivos para imprenta. Si creés que es un error, escribinos.</p>
            @break
        @case(\App\Enums\CalcoAccessState::Pending)
            <span class="inline-flex items-center justify-center gap-2 rounded-xl border border-amber-300 bg-amber-50 px-6 py-3 font-semibold text-amber-800 dark:border-amber-700 dark:bg-amber-950/40 dark:text-amber-200">
                Pedido en revisión
            </span>
            <p class="text-sm text-gray-500 dark:text-gray-400">Lo enviaste el {{ $access->pendingSince->format('d/m/Y') }}. Te avisamos por email cuando lo revisemos.</p>
            @break
        @case(\App\Enums\CalcoAccessState::Approved)
            <a href="#paquetes"
               class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-6 py-3 font-semibold text-white shadow-sm transition hover:bg-emerald-700">
                Generar mi paquete de archivos
            </a>
            <p class="text-sm text-gray-500 dark:text-gray-400">
                Acceso aprobado hasta el {{ $access->approvedUntil->format('d/m/Y') }} para {{ $access->approvedModels->pluck('name')->implode(', ') }}.
                @if($access->pendingSince)
                    Tenés otro pedido en revisión.
                @elseif($access->canRequest)
                    <a href="{{ route('store.calcos.print.request') }}" class="font-semibold underline">Pedir otros modelos</a>
                @endif
            </p>
            @break
        @case(\App\Enums\CalcoAccessState::CanRequest)
            @if($access->canRequest)
                <a href="{{ route('store.calcos.print.request') }}"
                   class="inline-flex items-center justify-center gap-2 rounded-xl bg-sky-700 px-6 py-3 font-semibold text-white shadow-sm transition hover:bg-sky-800 dark:bg-sky-500 dark:text-sky-950 dark:hover:bg-sky-400">
                    Solicitar acceso a los archivos
                </a>
                <p class="text-sm text-gray-500 dark:text-gray-400">Contanos dónde vas a pegarlas. Revisamos cada pedido a mano.</p>
            @endif
            @break
    @endswitch
</div>
