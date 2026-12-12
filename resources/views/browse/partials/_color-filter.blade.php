<div
    x-show="showColors"
    x-cloak
    class="border-t border-gray-200 dark:border-gray-700 pt-3 pb-1 space-y-4"
>

        {{-- Three color rows --}}
        @foreach([
            ['field' => 'coatColor1', 'param' => 'coat_color_1', 'label' => 'Color principal'],
            ['field' => 'coatColor2', 'param' => 'coat_color_2', 'label' => 'Color secundario'],
            ['field' => 'coatColor3', 'param' => 'coat_color_3', 'label' => 'Tercer color'],
        ] as $row)
            <div class="flex items-center gap-3 flex-wrap">
                {{-- Label --}}
                <span class="text-xs font-semibold text-gray-500 dark:text-gray-400 w-24 shrink-0">
                    {{ $row['label'] }}
                </span>

                {{-- Palette --}}
                <div class="flex items-center gap-1.5 flex-wrap">
                    @foreach($coatColors as $color)
                        @php
                            $label = $coatColorLabels[$color] ?? $color;
                            $field = $row['field'];
                            $param = $row['param'];
                        @endphp
                        <button
                            type="button"
                            title="{{ $label }}"
                            x-on:click="{{ $field }} = ({{ $field }} === '{{ $color }}' ? '' : '{{ $color }}'); submitFilters()"
                            class="relative rounded-full border-2 transition-all w-7 h-7 shrink-0 hover:scale-110 focus:outline-none focus:ring-2 focus:ring-offset-1 focus:ring-violet-500"
                            :class="{{ $field }} === '{{ $color }}'
                                ? 'border-violet-500 dark:border-violet-400 ring-2 ring-violet-300 dark:ring-violet-600 scale-110'
                                : 'border-gray-300 dark:border-gray-600 hover:border-gray-400'"
                            style="background-color: {{ $color }}; {{ $color === '#FFFFFF' || $color === '#FFFDD0' ? 'border-color: #d1d5db;' : '' }}"
                        >
                            {{-- Check mark for selected --}}
                            <span
                                x-show="{{ $field }} === '{{ $color }}'"
                                class="absolute inset-0 flex items-center justify-center"
                            >
                                <svg
                                    class="w-3.5 h-3.5 drop-shadow"
                                    fill="none"
                                    stroke="{{ in_array($color, ['#FFFFFF', '#FFFDD0', '#C0C0C0', '#E5AA70', '#FFD700']) ? '#374151' : '#ffffff' }}"
                                    viewBox="0 0 24 24"
                                >
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/>
                                </svg>
                            </span>
                        </button>
                    @endforeach
                </div>

                {{-- Hidden input --}}
                <input type="hidden" name="{{ $row['param'] }}" :value="{{ $row['field'] }} ?? ''">

                {{-- Selected preview + clear --}}
                <div
                    x-show="{{ $row['field'] }}"
                    class="flex items-center gap-2 ml-1"
                >
                    <div
                        class="w-5 h-5 rounded-full border border-gray-400 dark:border-gray-500 shrink-0"
                        :style="'background-color:' + {{ $row['field'] }}"
                    ></div>
                    <button
                        type="button"
                        x-on:click="{{ $row['field'] }} = ''; submitFilters()"
                        class="text-xs text-gray-400 dark:text-gray-500 hover:text-red-500 dark:hover:text-red-400 transition"
                        title="Quitar este color"
                    >
                        ✕
                    </button>
                </div>
            </div>
        @endforeach

</div>
