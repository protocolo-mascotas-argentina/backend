@if($casePost && $casePost->activeGatherings->isNotEmpty())
<div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6 my-6">
    <h2 class="text-2xl font-bold mb-4 text-gray-900 dark:text-gray-100">Agrupaciones de Apoyo</h2>
    <p class="text-sm text-gray-600 dark:text-gray-300 mb-6">
        Las siguientes agrupaciones están monitoreando y apoyando este caso de búsqueda:
    </p>

    <div class="space-y-4">
        @foreach($casePost->activeGatherings as $gathering)
        <div class="bg-gradient-to-r from-purple-50 to-indigo-50 dark:from-purple-950 dark:to-indigo-950 rounded-lg p-4 border-l-4 border-purple-500 dark:border-purple-400">
            <div class="flex items-start space-x-4">
                <div class="flex-shrink-0">
                    <img src="{{ $gathering->getAvatarUrl() }}" alt="{{ $gathering->name }}" class="w-16 h-16 rounded-full object-cover">
                </div>
                <div class="flex-1 min-w-0">
                    <a href="{{ route('gatherings.show', $gathering->slug) }}" class="text-lg font-bold text-purple-900 dark:text-purple-200 hover:text-purple-700 dark:hover:text-purple-300 transition">
                        {{ $gathering->name }}
                    </a>
                    @if($gathering->is_verified)
                    <span class="ml-2 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200">
                        <svg class="h-3 w-3 mr-1" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z" clip-rule="evenodd" />
                        </svg>
                        Verificada
                    </span>
                    @endif

                    @if($gathering->zone)
                    <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">
                        <svg class="inline h-4 w-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1115 0z" />
                        </svg>
                        {{ $gathering->zone }}
                    </p>
                    @endif

                    @if($gathering->pivot->notes)
                    <p class="text-sm text-gray-700 dark:text-gray-300 mt-2 italic">
                        "{{ $gathering->pivot->notes }}"
                    </p>
                    @endif

                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-2">
                        Asignada el {{ \Carbon\Carbon::parse($gathering->pivot->assigned_at)->format('d/m/Y') }}
                    </p>
                </div>

                @auth
                @if(auth()->user()->can(\App\Enums\PetPostAbility::Manage, $casePost) || $gathering->isAdmin(auth()->user()))
                <div class="flex-shrink-0">
                    <form action="{{ $casePost->gatheringRoute('detach', $gathering->slug) }}" method="POST" data-confirm="¿Estás seguro de que querés remover esta agrupación del caso?">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-red-600 hover:text-red-800 dark:text-red-400 dark:hover:text-red-300 text-sm font-medium">
                            Remover
                        </button>
                    </form>
                </div>
                @endif
                @endauth
            </div>
        </div>
        @endforeach
    </div>

    @auth
    @can(\App\Enums\PetPostAbility::Manage, $casePost)
    <div class="mt-6 pt-6 border-t border-gray-200 dark:border-gray-700">
        <p class="text-sm text-gray-600 dark:text-gray-400 mb-3">
            ¿Querés agregar otra agrupación para que ayude con este caso?
        </p>
        <a href="{{ route('gatherings.index') }}" class="inline-flex items-center px-4 py-2 bg-purple-600 hover:bg-purple-700 dark:bg-purple-700 dark:hover:bg-purple-600 text-white text-sm font-medium rounded-lg transition">
            <svg class="h-4 w-4 mr-2" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            Ver Agrupaciones
        </a>
    </div>
    @endcan
    @endauth
</div>
@endif
