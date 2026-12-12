<div class="w-full mx-auto max-w-5xl px-2" x-data="{ openFaq: null }">
    <!-- Header Section -->
    <div class="text-center mb-12">
        <div class="inline-flex items-center justify-center p-2 bg-gradient-to-r from-indigo-500 to-purple-600 rounded-full mb-4">
            <svg class="w-8 h-8 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 5.25h.008v.008H12v-.008Z" />
            </svg>
        </div>
        <h2 class="text-4xl md:text-5xl font-bold bg-gradient-to-r from-indigo-600 via-purple-600 to-pink-600 bg-clip-text text-transparent mb-4">
            Preguntas Frecuentes
        </h2>
        <p class="text-lg md:text-xl text-gray-600 dark:text-gray-400 max-w-2xl mx-auto">
            Respuestas a las preguntas más comunes sobre cómo ayudamos a reunir mascotas con sus familias
        </p>
    </div>

    <!-- FAQ Cards -->
    <div class="space-y-4">
        @foreach ($faqs as $index => $faq)
            @php
                // Cycle through different color schemes
                $colors = [
                    ['gradient' => 'from-blue-500 to-cyan-500', 'bg' => 'bg-blue-50', 'border' => 'border-blue-200', 'text' => 'text-blue-700', 'dark-bg' => 'dark:bg-blue-900/20', 'dark-border' => 'dark:border-blue-800'],
                    ['gradient' => 'from-purple-500 to-pink-500', 'bg' => 'bg-purple-50', 'border' => 'border-purple-200', 'text' => 'text-purple-700', 'dark-bg' => 'dark:bg-purple-900/20', 'dark-border' => 'dark:border-purple-800'],
                    ['gradient' => 'from-green-500 to-emerald-500', 'bg' => 'bg-green-50', 'border' => 'border-green-200', 'text' => 'text-green-700', 'dark-bg' => 'dark:bg-green-900/20', 'dark-border' => 'dark:border-green-800'],
                    ['gradient' => 'from-orange-500 to-red-500', 'bg' => 'bg-orange-50', 'border' => 'border-orange-200', 'text' => 'text-orange-700', 'dark-bg' => 'dark:bg-orange-900/20', 'dark-border' => 'dark:border-orange-800'],
                    ['gradient' => 'from-indigo-500 to-blue-500', 'bg' => 'bg-indigo-50', 'border' => 'border-indigo-200', 'text' => 'text-indigo-700', 'dark-bg' => 'dark:bg-indigo-900/20', 'dark-border' => 'dark:border-indigo-800'],
                    ['gradient' => 'from-pink-500 to-rose-500', 'bg' => 'bg-pink-50', 'border' => 'border-pink-200', 'text' => 'text-pink-700', 'dark-bg' => 'dark:bg-pink-900/20', 'dark-border' => 'dark:border-pink-800'],
                ];
                $colorScheme = $colors[$index % count($colors)];
            @endphp

            <div class="group rounded-2xl overflow-hidden shadow-lg hover:shadow-2xl transition-all duration-300 transform hover:-translate-y-1 {{ $colorScheme['bg'] }} {{ $colorScheme['dark-bg'] }} border-2 {{ $colorScheme['border'] }} {{ $colorScheme['dark-border'] }}">
                <!-- Question Button -->
                <button
                    @click="openFaq === {{ $faq->id }} ? openFaq = null : openFaq = {{ $faq->id }}"
                    class="w-full px-6 py-5 text-left flex items-start justify-between gap-4 focus:outline-none focus:ring-4 focus:ring-offset-2 focus:ring-purple-500 transition-all duration-200"
                    :aria-expanded="openFaq === {{ $faq->id }}"
                    aria-controls="faq-answer-{{ $faq->id }}"
                >
                    <div class="flex items-start gap-4 flex-1">
                        <!-- Gradient Icon -->
                        <div class="flex-shrink-0 mt-1">
                            <div class="w-10 h-10 rounded-full bg-blue-500 {{ $colorScheme['gradient'] }} flex items-center justify-center shadow-sm">
                                <span class="text-white font-bold text-lg">{{ $index + 1 }}</span>
                            </div>
                        </div>

                        <!-- Question Text -->
                        <div class="flex-1 pt-1">
                            <h3 class="text-xl md:text-2xl font-bold text-gray-900 dark:text-white leading-relaxed group-hover:{{ $colorScheme['text'] }} transition-colors duration-200">
                                {{ $faq->question }}
                            </h3>
                        </div>
                    </div>

                    <!-- Expand/Collapse Icon -->
                    <div class="flex-shrink-0 pt-2">
                        <div
                            class="w-8 h-8 rounded-full bg-gradient-to-br {{ $colorScheme['gradient'] }} flex items-center justify-center shadow-md transform transition-all duration-300"
                            :class="{ 'rotate-180 scale-110': openFaq === {{ $faq->id }} }"
                        >
                            <svg class="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M19 9l-7 7-7-7"></path>
                            </svg>
                        </div>
                    </div>
                </button>

                <!-- Answer Content -->
                <div
                    x-show="openFaq === {{ $faq->id }}"
                    x-collapse
                    id="faq-answer-{{ $faq->id }}"
                    class="border-t-2 {{ $colorScheme['border'] }} {{ $colorScheme['dark-border'] }}"
                >
                    <div class="px-2 py-4 bg-white dark:bg-gray-800">
                        <div class="pl-6">
                            <div class="prose prose-lg max-w-none dark:prose-invert prose-headings:text-gray-900 dark:prose-headings:text-white prose-p:text-gray-700 dark:prose-p:text-gray-300 prose-p:text-lg prose-p:leading-relaxed prose-a:{{ $colorScheme['text'] }} prose-a:no-underline hover:prose-a:underline prose-strong:{{ $colorScheme['text'] }} prose-ul:text-gray-700 dark:prose-ul:text-gray-300">
                                {!! $faq->rendered_answer !!}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <!-- Empty State -->
    @if($faqs->isEmpty())
        <div class="text-center py-16 px-4">
            <div class="inline-flex items-center justify-center w-20 h-20 rounded-full bg-blue-500 dark:from-gray-700 dark:to-gray-800 mb-6">
                <svg class="w-10 h-10 text-gray-400 dark:text-gray-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.45 1.827v.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 5.25h.008v.008H12v-.008Z" />
                </svg>
            </div>
            <h3 class="text-2xl font-bold text-gray-900 dark:text-white mb-2">No hay preguntas frecuentes</h3>
            <p class="text-lg text-gray-600 dark:text-gray-400">Estamos trabajando en agregar contenido útil para ti.</p>
        </div>
    @endif
</div>
