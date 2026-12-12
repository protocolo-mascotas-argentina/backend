{{-- Member view of a network: onboarding, missions, and the personal share link. --}}
<div class="mt-6 space-y-6">
    @if (! $membership->isActive())
        <div class="rounded-2xl border border-amber-200 dark:border-amber-800 bg-amber-50 dark:bg-amber-900/30 p-5 text-amber-900 dark:text-amber-100">
            <p class="font-semibold">Confirmá tu email para empezar a ayudar</p>
            <p class="mt-1 text-sm">Te mandamos un email a {{ auth()->user()->email }}. Cuando lo confirmes vas a poder marcar misiones como hechas.</p>
            <form method="POST" action="{{ route('verification.send') }}" class="mt-3">
                @csrf
                <button type="submit" class="text-sm font-medium underline">Reenviar el email</button>
            </form>
        </div>
    @endif

    @if ($justJoined && $firstMission)
        <div class="rounded-2xl border-2 border-green-500 bg-white dark:bg-gray-800 p-6 shadow">
            <p class="text-xs font-semibold uppercase tracking-wide text-green-700 dark:text-green-400">Tu primera misión</p>
            <h2 class="mt-1 text-xl font-bold text-gray-900 dark:text-white">{{ $firstMission->title }}</h2>
            <p class="mt-2 text-gray-600 dark:text-gray-300">{{ $firstMission->body }}</p>
            @if ($firstMission->pet)
                <a href="{{ route('pet.profile', $firstMission->pet) }}" class="mt-3 inline-block text-sm font-medium text-green-700 dark:text-green-400 underline">Ver el aviso de {{ $firstMission->pet->name ?? 'la mascota' }}</a>
            @endif
        </div>
    @endif

    <div class="rounded-2xl bg-white dark:bg-gray-800 shadow p-6">
        <h2 class="text-lg font-bold text-gray-900 dark:text-white">Misiones abiertas</h2>
        @forelse ($missions as $mission)
            <div class="mt-4 rounded-lg border border-gray-200 dark:border-gray-700 p-4">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="font-semibold text-gray-900 dark:text-white">{{ $mission->title }}</p>
                        @if ($mission->body)
                            <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">{{ $mission->body }}</p>
                        @endif
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                            @if ($mission->pet)
                                <a href="{{ route('pet.profile', $mission->pet) }}" class="underline">{{ $mission->pet->reference() }}</a> ·
                            @endif
                            {{ $mission->checkins_count }} {{ $mission->checkins_count === 1 ? 'vecino ya lo hizo' : 'vecinos ya lo hicieron' }}
                        </p>
                    </div>
                    @if ($mission->done_by_viewer)
                        <span class="inline-flex items-center rounded-full bg-green-100 dark:bg-green-900/40 px-3 py-1 text-sm font-medium text-green-700 dark:text-green-300">✓ Lo hiciste</span>
                    @elseif ($membership->isActive())
                        <form method="POST" action="{{ route('local-network.missions.checkin', $mission) }}">
                            @csrf
                            <button type="submit" class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white text-sm font-semibold rounded-lg">Lo hice</button>
                        </form>
                    @endif
                </div>
            </div>
        @empty
            <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">No hay misiones abiertas ahora. Te avisamos cuando haya un caso nuevo en la zona.</p>
        @endforelse
    </div>

    <div class="rounded-2xl bg-white dark:bg-gray-800 shadow p-6"
        x-data="{ copied: false, url: @js($membership->referralUrl()) }">
        <h2 class="text-lg font-bold text-gray-900 dark:text-white">Sumá vecinos con tu link</h2>
        <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">Mandalo a tus grupos del barrio. Cada persona que se suma con tu link queda en la red.</p>
        <div class="mt-3 flex flex-col sm:flex-row gap-2">
            <input type="text" readonly :value="url" class="min-w-0 grow rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white text-sm">
            <button type="button" @click="navigator.clipboard.writeText(url); copied = true; setTimeout(() => copied = false, 2000)"
                class="px-4 py-2 rounded-lg border border-gray-300 dark:border-gray-600 text-sm font-medium text-gray-800 dark:text-gray-100">
                <span x-text="copied ? '¡Copiado!' : 'Copiar'"></span>
            </button>
            <a :href="'https://wa.me/?text=' + encodeURIComponent(@js('Me sumé a la ' . $network->name . ', vecinos que se ayudan a encontrar mascotas. Sumate acá: ') + url)"
                target="_blank" rel="noopener"
                class="px-4 py-2 rounded-lg bg-green-600 hover:bg-green-700 text-white text-sm font-semibold text-center">
                Compartir por WhatsApp
            </a>
        </div>
    </div>

    <form method="POST" action="{{ route('local-network.leave', $network) }}" class="text-right">
        @csrf
        <button type="submit" class="text-xs text-gray-500 dark:text-gray-400 underline">Salir de esta red</button>
    </form>
</div>
