<div class="bg-white dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700 shadow-sm sticky top-[64px] z-40 transition-colors">
    <form
        x-ref="filterForm"
        method="GET"
        action="{{ route('browse-pets.index') }}"
        class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8"
    >

        {{-- Header: always visible --}}
        @php
            $extraFiltersCount = count($activeFilters) - 1;
            $conditionChipColor = match($condition) {
                'found' => 'bg-green-100 dark:bg-green-900/40 text-green-700 dark:text-green-300 border-green-200 dark:border-green-700',
                'seen'  => 'bg-blue-100 dark:bg-blue-900/40 text-blue-700 dark:text-blue-300 border-blue-200 dark:border-blue-700',
                default => 'bg-red-100 dark:bg-red-900/40 text-red-700 dark:text-red-300 border-red-200 dark:border-red-700',
            };
            $conditionLabel = ['lost' => 'Perdidas', 'found' => 'Encontradas', 'seen' => 'Avistadas'][$condition] ?? $condition;
        @endphp
        <div class="flex items-center justify-between py-2.5">
            <div class="flex items-center gap-2 text-sm">
                <svg class="w-4 h-4 text-gray-400 dark:text-gray-500 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2a1 1 0 01-.293.707L13 13.414V19a1 1 0 01-.553.894l-4 2A1 1 0 017 21v-7.586L3.293 6.707A1 1 0 013 6V4z"/>
                </svg>
                <span class="font-semibold text-gray-700 dark:text-gray-200">Filtros</span>
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium border {{ $conditionChipColor }}">
                    {{ $conditionLabel }}
                </span>
                @if($extraFiltersCount > 0)
                    <span class="inline-flex items-center justify-center min-w-[1.25rem] h-5 px-1 text-xs font-bold rounded-full bg-indigo-600 text-white">
                        +{{ $extraFiltersCount }}
                    </span>
                @endif
            </div>
            <button
                type="button"
                x-on:click="showFilters = !showFilters"
                class="flex items-center gap-1 text-sm font-medium text-gray-500 dark:text-gray-400 hover:text-indigo-600 dark:hover:text-indigo-400 transition shrink-0"
            >
                <span x-text="showFilters ? 'Ocultar' : 'Mostrar'" class="hidden sm:inline"></span>
                <svg class="w-4 h-4 transition-transform duration-200" :class="showFilters ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                </svg>
            </button>
        </div>

        {{-- Collapsible filter body --}}
        <div
            x-show="showFilters"
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 -translate-y-1"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 -translate-y-1"
            class="border-t border-gray-100 dark:border-gray-700 py-3 space-y-3"
        >

            {{-- Row 1: Post type | Pet characteristics | Tolerance --}}
            <div class="flex flex-wrap items-center gap-3">

                {{-- Condition tabs --}}
                <div class="flex rounded-lg border border-gray-300 dark:border-gray-600 overflow-hidden text-sm font-semibold shrink-0">
                    @foreach([
                        'lost'  => ['label' => 'Perdidas',    'color' => 'red'],
                        'found' => ['label' => 'Encontradas', 'color' => 'green'],
                        'seen'  => ['label' => 'Avistadas',   'color' => 'blue'],
                    ] as $value => $cfg)
                        <label class="relative cursor-pointer" title="{{ $cfg['label'] }}">
                            <input
                                type="radio"
                                name="condition"
                                value="{{ $value }}"
                                class="sr-only peer"
                                {{ $condition === $value ? 'checked' : '' }}
                                x-on:change="submitFilters()"
                            >
                            @php
                                $active = match($cfg['color']) {
                                    'red'   => 'peer-checked:bg-red-600 peer-checked:text-white',
                                    'green' => 'peer-checked:bg-green-600 peer-checked:text-white',
                                    'blue'  => 'peer-checked:bg-blue-600 peer-checked:text-white',
                                    default => '',
                                };
                            @endphp
                            <span class="block px-3 py-2 bg-white dark:bg-gray-800 text-gray-600 dark:text-gray-300 {{ $active }} hover:bg-gray-50 dark:hover:bg-gray-700 transition select-none">
                                {{ $cfg['label'] }}
                            </span>
                        </label>
                    @endforeach
                </div>

                <div class="h-7 w-px bg-gray-200 dark:bg-gray-700 shrink-0 self-center hidden sm:block"></div>

                {{-- Species pills --}}
                <div class="flex rounded-lg border border-gray-300 dark:border-gray-600 overflow-hidden text-sm shrink-0">
                    @foreach(['' => 'Todos', 'D' => '🐕 Perros', 'C' => '🐈 Gatos'] as $value => $label)
                        <label class="relative cursor-pointer">
                            <input
                                type="radio"
                                name="species"
                                value="{{ $value }}"
                                class="sr-only peer"
                                {{ ($species ?? '') === $value ? 'checked' : '' }}
                                x-on:change="submitFilters()"
                            >
                            <span class="block px-3 py-2 bg-white dark:bg-gray-800 text-gray-600 dark:text-gray-300 peer-checked:bg-amber-500 peer-checked:text-white hover:bg-gray-50 dark:hover:bg-gray-700 transition select-none font-medium">
                                {{ $label }}
                            </span>
                        </label>
                    @endforeach
                </div>

                {{-- Gender pills --}}
                <div class="flex rounded-lg border border-gray-300 dark:border-gray-600 overflow-hidden text-sm shrink-0">
                    @foreach(['' => 'Ambos', 'M' => '♂ Macho', 'F' => '♀ Hembra'] as $value => $label)
                        <label class="relative cursor-pointer">
                            <input
                                type="radio"
                                name="gender"
                                value="{{ $value }}"
                                class="sr-only peer"
                                {{ ($gender ?? '') === $value ? 'checked' : '' }}
                                x-on:change="submitFilters()"
                            >
                            <span class="block px-3 py-2 bg-white dark:bg-gray-800 text-gray-600 dark:text-gray-300 peer-checked:bg-indigo-500 peer-checked:text-white hover:bg-gray-50 dark:hover:bg-gray-700 transition select-none font-medium">
                                {{ $label }}
                            </span>
                        </label>
                    @endforeach
                </div>

                {{-- Size pills --}}
                <div class="flex rounded-lg border border-gray-300 dark:border-gray-600 overflow-hidden text-sm shrink-0">
                    @foreach([
                        ''  => ['label' => 'Todos', 'tip' => 'Todos los tamaños'],
                        '1' => ['label' => 'XS',    'tip' => 'Muy Pequeño'],
                        '2' => ['label' => 'S',     'tip' => 'Pequeño'],
                        '3' => ['label' => 'M',     'tip' => 'Mediano'],
                        '4' => ['label' => 'L',     'tip' => 'Grande'],
                        '5' => ['label' => 'XL',    'tip' => 'Muy Grande'],
                    ] as $value => $cfg)
                        <label class="relative cursor-pointer" title="{{ $cfg['tip'] }}">
                            <input
                                type="radio"
                                name="size"
                                value="{{ $value }}"
                                class="sr-only peer"
                                {{ (string) ($size ?? '') === $value ? 'checked' : '' }}
                                x-on:change="submitFilters()"
                            >
                            <span class="block px-3 py-2 bg-white dark:bg-gray-800 text-gray-600 dark:text-gray-300 peer-checked:bg-teal-500 peer-checked:text-white hover:bg-gray-50 dark:hover:bg-gray-700 transition select-none font-medium">
                                {{ $cfg['label'] }}
                            </span>
                        </label>
                    @endforeach
                </div>

                {{-- Coat length pills --}}
                <div class="flex rounded-lg border border-gray-300 dark:border-gray-600 overflow-hidden text-sm shrink-0">
                    @foreach([
                        ''  => ['label' => 'Todos', 'tip' => 'Cualquier largo de pelo'],
                        '0' => ['label' => 'Sin pelo', 'tip' => 'Sin pelo'],
                        '1' => ['label' => 'Corto',    'tip' => 'Pelo corto'],
                        '2' => ['label' => 'Medio',    'tip' => 'Pelo medio'],
                        '3' => ['label' => 'Largo',    'tip' => 'Pelo largo'],
                    ] as $value => $cfg)
                        <label class="relative cursor-pointer" title="{{ $cfg['tip'] }}">
                            <input
                                type="radio"
                                name="coat_length"
                                value="{{ $value }}"
                                class="sr-only peer"
                                {{ (string) ($coatLength ?? '') === $value ? 'checked' : '' }}
                                x-on:change="submitFilters()"
                            >
                            <span class="block px-3 py-2 bg-white dark:bg-gray-800 text-gray-600 dark:text-gray-300 peer-checked:bg-orange-500 peer-checked:text-white hover:bg-gray-50 dark:hover:bg-gray-700 transition select-none font-medium">
                                {{ $cfg['label'] }}
                            </span>
                        </label>
                    @endforeach
                </div>

                {{-- Tail pills --}}
                <div class="flex rounded-lg border border-gray-300 dark:border-gray-600 overflow-hidden text-sm shrink-0">
                    @foreach([
                        ''  => ['label' => 'Todas', 'tip' => 'Cualquier tipo de cola'],
                        '0' => ['label' => 'Cortada', 'tip' => 'Cola cortada'],
                        '1' => ['label' => 'Natural',  'tip' => 'Cola natural'],
                    ] as $value => $cfg)
                        <label class="relative cursor-pointer" title="{{ $cfg['tip'] }}">
                            <input
                                type="radio"
                                name="tail_length"
                                value="{{ $value }}"
                                class="sr-only peer"
                                {{ (string) ($tailLength ?? '') === $value ? 'checked' : '' }}
                                x-on:change="submitFilters()"
                            >
                            <span class="block px-3 py-2 bg-white dark:bg-gray-800 text-gray-600 dark:text-gray-300 peer-checked:bg-pink-500 peer-checked:text-white hover:bg-gray-50 dark:hover:bg-gray-700 transition select-none font-medium">
                                {{ $cfg['label'] }}
                            </span>
                        </label>
                    @endforeach
                </div>

                <div class="h-7 w-px bg-gray-200 dark:bg-gray-700 shrink-0 self-center hidden sm:block"></div>

                {{-- Tolerance --}}
                <div class="flex rounded-lg border border-gray-300 dark:border-gray-600 overflow-hidden text-sm shrink-0">
                    @foreach([
                        'strict' => ['label' => 'Estricto', 'tip' => 'Tamaño y color exactos'],
                        'medium' => ['label' => 'Normal',   'tip' => 'Tonos muy similares'],
                        'loose'  => ['label' => 'Amplio',   'tip' => 'Color similar · ±1 talla'],
                    ] as $value => $cfg)
                        <label class="relative cursor-pointer" title="{{ $cfg['tip'] }}">
                            <input
                                type="radio"
                                name="color_tolerance"
                                value="{{ $value }}"
                                class="sr-only peer"
                                {{ $colorTolerance === $value ? 'checked' : '' }}
                                x-on:change="submitFilters()"
                            >
                            <span class="block px-3 py-2 bg-white dark:bg-gray-800 text-gray-600 dark:text-gray-300 peer-checked:bg-violet-600 peer-checked:text-white hover:bg-gray-50 dark:hover:bg-gray-700 transition select-none font-medium">
                                {{ $cfg['label'] }}
                            </span>
                        </label>
                    @endforeach
                </div>

            </div>

            {{-- Row 2: Location + sort | Colors + extras --}}
            <div class="flex flex-wrap items-center gap-3">

                {{-- Province select --}}
                <select
                    name="state"
                    x-on:change="submitFilters()"
                    class="text-sm border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-2 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 transition"
                >
                    <option value="">Toda Argentina</option>
                    @foreach($states as $value => $label)
                        <option value="{{ $value }}" {{ $state === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>

                {{-- Sort --}}
                <select
                    name="sort"
                    x-on:change="submitFilters()"
                    class="text-sm border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-2 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 transition"
                >
                    <option value="newest" {{ $sort === 'newest' ? 'selected' : '' }}>Más recientes</option>
                    <option value="oldest" {{ $sort === 'oldest' ? 'selected' : '' }}>Más antiguas</option>
                </select>

                {{-- Breed text filter --}}
                <input
                    type="text"
                    name="breed"
                    value="{{ $breed ?? '' }}"
                    placeholder="Raza..."
                    x-on:change="submitFilters()"
                    class="text-sm border border-gray-300 dark:border-gray-600 rounded-lg px-3 py-2 bg-white dark:bg-gray-800 text-gray-700 dark:text-gray-200 placeholder-gray-400 dark:placeholder-gray-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 transition w-32"
                >

                <div class="h-7 w-px bg-gray-200 dark:bg-gray-700 shrink-0 self-center hidden sm:block"></div>

                {{-- Color filter toggle --}}
                <button
                    type="button"
                    x-on:click="showColors = !showColors"
                    class="flex items-center gap-1.5 px-3 py-2 text-sm font-medium rounded-lg border transition shrink-0"
                    :class="showColors || coatColor1 || coatColor2 || coatColor3
                        ? 'border-violet-400 dark:border-violet-500 bg-violet-50 dark:bg-violet-900/30 text-violet-700 dark:text-violet-300'
                        : 'border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 text-gray-600 dark:text-gray-300 hover:bg-gray-50 dark:hover:bg-gray-700'"
                    title="Filtrar por color de pelaje"
                >
                    <span class="flex items-center gap-0.5">
                        <template x-if="coatColor1">
                            <span class="w-3.5 h-3.5 rounded-full border border-gray-400 inline-block" :style="'background:' + coatColor1"></span>
                        </template>
                        <template x-if="coatColor2">
                            <span class="w-3.5 h-3.5 rounded-full border border-gray-400 inline-block" :style="'background:' + coatColor2"></span>
                        </template>
                        <template x-if="coatColor3">
                            <span class="w-3.5 h-3.5 rounded-full border border-gray-400 inline-block" :style="'background:' + coatColor3"></span>
                        </template>
                        <template x-if="!coatColor1 && !coatColor2 && !coatColor3">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01"/>
                            </svg>
                        </template>
                    </span>
                    <span>Colores</span>
                    <svg class="w-3 h-3 transition-transform" :class="showColors ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </button>

                {{-- Include expired toggle --}}
                <label class="flex items-center gap-2 cursor-pointer text-sm text-gray-600 dark:text-gray-300 shrink-0">
                    <input
                        type="checkbox"
                        name="include_expired"
                        value="1"
                        {{ $includeExpired ? 'checked' : '' }}
                        x-on:change="submitFilters()"
                        class="w-4 h-4 rounded border-gray-300 dark:border-gray-600 text-indigo-600 focus:ring-indigo-500"
                    >
                    <span>Incluir vencidas</span>
                </label>

                {{-- Include reunited toggle --}}
                <label class="flex items-center gap-2 cursor-pointer text-sm text-gray-600 dark:text-gray-300 shrink-0">
                    <input
                        type="checkbox"
                        name="include_reunited"
                        value="1"
                        {{ $includeReunited ? 'checked' : '' }}
                        x-on:change="submitFilters()"
                        class="w-4 h-4 rounded border-gray-300 dark:border-gray-600 text-green-600 focus:ring-green-500"
                    >
                    <span>Incluir reencontradas</span>
                </label>

                {{-- Loading indicator --}}
                <div x-show="loading" class="ml-auto" x-cloak>
                    <svg class="animate-spin h-5 w-5 text-indigo-600 dark:text-indigo-400" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                    </svg>
                </div>

            </div>

            {{-- Color filter panel (inside form so hidden inputs are submitted) --}}
            @include('browse.partials._color-filter')

        </div>
    </form>

</div>
