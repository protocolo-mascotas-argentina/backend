<div class="bg-white dark:bg-gray-900">
  <div class="mx-auto max-w-7xl px-6 py-16 sm:py-20 lg:px-8">
    <div class="overflow-hidden bg-green-600 dark:bg-green-700 rounded-2xl border border-green-700 dark:border-green-600">
      <div class="lg:flex lg:items-center lg:gap-x-8 p-8 sm:p-10 lg:p-12">

        {{-- Content Section --}}
        <div class="flex-1">
          <div class="flex items-start gap-4 mb-4">
            <div class="shrink-0">
              <svg class="h-12 w-12 text-white" xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 16 16">
                <path d="M13.601 2.326A7.85 7.85 0 0 0 7.994 0C3.627 0 .068 3.558.064 7.926c0 1.399.366 2.76 1.057 3.965L0 16l4.204-1.102a7.9 7.9 0 0 0 3.79.965h.004c4.368 0 7.926-3.558 7.93-7.93A7.9 7.9 0 0 0 13.6 2.326zM7.994 14.521a6.6 6.6 0 0 1-3.356-.92l-.24-.144-2.494.654.666-2.433-.156-.251a6.56 6.56 0 0 1-1.007-3.505c0-3.626 2.957-6.584 6.591-6.584a6.56 6.56 0 0 1 4.66 1.931 6.56 6.56 0 0 1 1.928 4.66c-.004 3.639-2.961 6.592-6.592 6.592m3.615-4.934c-.197-.099-1.17-.578-1.353-.646-.182-.065-.315-.099-.445.099-.133.197-.513.646-.627.775-.114.133-.232.148-.43.05-.197-.1-.836-.308-1.592-.985-.59-.525-.985-1.175-1.103-1.372-.114-.198-.011-.304.088-.403.087-.088.197-.232.296-.346.1-.114.133-.198.198-.33.065-.134.034-.248-.015-.347-.05-.099-.445-1.076-.612-1.47-.16-.389-.323-.335-.445-.34-.114-.007-.247-.007-.38-.007a.73.73 0 0 0-.529.247c-.182.198-.691.677-.691 1.654s.71 1.916.81 2.049c.098.133 1.394 2.132 3.383 2.992.47.205.84.326 1.129.418.475.152.904.129 1.246.08.38-.058 1.171-.48 1.338-.943.164-.464.164-.86.114-.943-.049-.084-.182-.133-.38-.232"/>
              </svg>
            </div>
            <div>
              <h2 class="text-2xl sm:text-3xl font-bold text-white mb-2">
                {{ $heading ?? 'Canal de Encontrados y Avistados' }}
              </h2>
              <p class="text-base text-white/90 leading-relaxed">
                Unite a nuestro canal oficial de WhatsApp y recibí notificaciones de mascotas encontradas y avistadas.
              </p>
            </div>
          </div>

          <div class="mt-6 flex flex-wrap items-center gap-x-6 gap-y-3 text-sm text-white/90">
            <div class="flex items-center gap-2">
              <svg class="h-5 w-5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
              </svg>
              <span>Alertas en tiempo real</span>
            </div>
            <div class="flex items-center gap-2">
              <svg class="h-5 w-5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
              </svg>
              <span>100% Gratis</span>
            </div>
            <div class="flex items-center gap-2">
              <svg class="h-5 w-5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
              </svg>
              <span>Solo lectura</span>
            </div>
          </div>
        </div>

        {{-- CTA Button Section --}}
        <div class="mt-8 lg:mt-0 lg:shrink-0">
          <a
            href="{{ $whatsappChannelUrl() }}"
            target="_blank"
            class="group inline-flex items-center justify-center gap-3 w-full lg:w-auto px-8 py-4 bg-white dark:bg-gray-900 text-green-600 dark:text-green-400 rounded-lg font-semibold text-lg hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors duration-200"
          >
            <span class="text-gray-900 dark:text-white">{{ $text ?? 'Ver en WhatsApp' }}</span>
            <svg class="h-5 w-5 text-gray-900 dark:text-white group-hover:translate-x-0.5 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
            </svg>
          </a>
        </div>
      </div>
    </div>
  </div>
</div>
