<section id="statsSection" class="relative bg-white dark:bg-gray-900 py-16 sm:py-24 lg:py-32 transition-colors duration-300">
  <div class="mx-auto max-w-7xl px-6 lg:px-8">
    <div class="mx-auto max-w-2xl lg:mx-0 lg:max-w-none">
      <!-- Heading -->
      <div class="text-center lg:text-left mb-12 lg:mb-16">
        <h2 class="text-3xl sm:text-4xl lg:text-5xl font-bold tracking-tight text-gray-900 dark:text-white mb-4">
          Nuestra Misión
        </h2>
        <div class="w-24 h-1 bg-gradient-to-r from-orange-500 to-amber-500 mx-auto lg:mx-0 rounded-full"></div>
      </div>

      <div class="grid lg:grid-cols-2 gap-12 lg:gap-16 items-start">
        <!-- Mission Statement -->
        <div class="space-y-6">
          <p class="text-lg sm:text-xl leading-relaxed text-gray-700 dark:text-gray-300">
            Nuestro propósito es brindar un <span class="font-semibold text-orange-600 dark:text-orange-500">recurso esencial</span>
            que soluciona la problemática de las publicaciones de mascotas perdidas y encontradas, las cuales, por lo general,
            no perduran lo suficiente en el tiempo.
          </p>

          <p class="text-base leading-relaxed text-gray-600 dark:text-gray-400">
            Con dedicación, clasificamos meticulosamente la información de cada mascota reportada, permitiendo que
            nuestro <span class="font-semibold text-orange-600 dark:text-orange-500">sistema de búsqueda inteligente</span>
            opere de manera incesante en la búsqueda de coincidencias.
          </p>

          <div class="bg-gradient-to-br from-orange-50 to-amber-50 dark:from-orange-900/20 dark:to-amber-900/20 border border-orange-200 dark:border-orange-800 rounded-2xl p-6">
            <p class="text-base leading-relaxed text-gray-700 dark:text-gray-300">
              Invitamos a participar a rescatistas, familias de tránsito y voluntarios a aprovechar esta herramienta.
              En estas situaciones, <span class="font-bold text-orange-700 dark:text-orange-400">cada segundo es precioso</span>
              y la calidad de la información es fundamental.
            </p>
          </div>
        </div>

        <!-- Statistics Cards -->
        <div id="countersSection" class="grid grid-cols-2 gap-4">
          <!-- Lost Pets -->
          <div class="group bg-gradient-to-br from-red-50 to-orange-50 dark:from-red-900/20 dark:to-orange-900/20 border-2 border-red-200 dark:border-red-800 rounded-2xl p-6 hover:shadow-xl transition-all duration-300 hover:-translate-y-1">
            <div class="flex flex-col items-center text-center">
              <div class="w-12 h-12 bg-red-100 dark:bg-red-900/50 rounded-full flex items-center justify-center mb-4 group-hover:scale-110 transition-transform duration-300">
                <svg class="w-6 h-6 text-red-600 dark:text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
              </div>
              <dd id="lostCount" class="text-4xl lg:text-5xl font-bold text-red-700 dark:text-red-500 mb-2">{{ $lostCount ?? '' }}</dd>
              <dt class="text-sm font-medium text-gray-700 dark:text-gray-400">Perdidos</dt>
            </div>
          </div>

          <!-- Found Pets -->
          <div class="group bg-gradient-to-br from-green-50 to-emerald-50 dark:from-green-900/20 dark:to-emerald-900/20 border-2 border-green-200 dark:border-green-800 rounded-2xl p-6 hover:shadow-xl transition-all duration-300 hover:-translate-y-1">
            <div class="flex flex-col items-center text-center">
              <div class="w-12 h-12 bg-green-100 dark:bg-green-900/50 rounded-full flex items-center justify-center mb-4 group-hover:scale-110 transition-transform duration-300">
                <svg class="w-6 h-6 text-green-600 dark:text-green-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                </svg>
              </div>
              <dd id="foundCount" class="text-4xl lg:text-5xl font-bold text-green-700 dark:text-green-500 mb-2">{{ $foundCount ?? '' }}</dd>
              <dt class="text-sm font-medium text-gray-700 dark:text-gray-400">Encontrados</dt>
            </div>
          </div>

          <!-- Seen Pets -->
          <div class="group bg-gradient-to-br from-blue-50 to-indigo-50 dark:from-blue-900/20 dark:to-indigo-900/20 border-2 border-blue-200 dark:border-blue-800 rounded-2xl p-6 hover:shadow-xl transition-all duration-300 hover:-translate-y-1">
            <div class="flex flex-col items-center text-center">
              <div class="w-12 h-12 bg-blue-100 dark:bg-blue-900/50 rounded-full flex items-center justify-center mb-4 group-hover:scale-110 transition-transform duration-300">
                <svg class="w-6 h-6 text-blue-600 dark:text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                </svg>
              </div>
              <dd id="seenCount" class="text-4xl lg:text-5xl font-bold text-blue-700 dark:text-blue-500 mb-2">{{ $seenCount ?? '' }}</dd>
              <dt class="text-sm font-medium text-gray-700 dark:text-gray-400">Avistados</dt>
            </div>
          </div>

          <!-- Reunited -->
          <div class="group bg-gradient-to-br from-purple-50 to-pink-50 dark:from-purple-900/20 dark:to-pink-900/20 border-2 border-purple-200 dark:border-purple-800 rounded-2xl p-6 hover:shadow-xl transition-all duration-300 hover:-translate-y-1">
            <div class="flex flex-col items-center text-center">
              <div class="w-12 h-12 bg-purple-100 dark:bg-purple-900/50 rounded-full flex items-center justify-center mb-4 group-hover:scale-110 transition-transform duration-300">
                <svg class="w-6 h-6 text-purple-600 dark:text-purple-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
              </div>
              <dd id="reunitedCount" class="text-4xl lg:text-5xl font-bold text-purple-700 dark:text-purple-500 mb-2">{{ $reunitedCount ?? '' }}</dd>
              <dt class="text-sm font-medium text-gray-700 dark:text-gray-400">Reencuentros</dt>
            </div>
          </div>

          <!-- Users -->
          <div class="group bg-gradient-to-br from-orange-50 to-yellow-50 dark:from-orange-900/20 dark:to-yellow-900/20 border-2 border-orange-200 dark:border-orange-800 rounded-2xl p-6 hover:shadow-xl transition-all duration-300 hover:-translate-y-1">
            <div class="flex flex-col items-center text-center">
              <div class="w-12 h-12 bg-orange-100 dark:bg-orange-900/50 rounded-full flex items-center justify-center mb-4 group-hover:scale-110 transition-transform duration-300">
                <svg class="w-6 h-6 text-orange-600 dark:text-orange-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                </svg>
              </div>
              <dd id="usersCount" class="text-4xl lg:text-5xl font-bold text-orange-700 dark:text-orange-500 mb-2">{{ $usersCount ?? '' }}</dd>
              <dt class="text-sm font-medium text-gray-700 dark:text-gray-400">Usuarios</dt>
            </div>
          </div>

          <!-- Volunteers -->
          <div class="group bg-gradient-to-br from-teal-50 to-cyan-50 dark:from-teal-900/20 dark:to-cyan-900/20 border-2 border-teal-200 dark:border-teal-800 rounded-2xl p-6 hover:shadow-xl transition-all duration-300 hover:-translate-y-1">
            <div class="flex flex-col items-center text-center">
              <div class="w-12 h-12 bg-teal-100 dark:bg-teal-900/50 rounded-full flex items-center justify-center mb-4 group-hover:scale-110 transition-transform duration-300">
                <svg class="w-6 h-6 text-teal-600 dark:text-teal-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/>
                </svg>
              </div>
              <dd id="volunteersCount" class="text-4xl lg:text-5xl font-bold text-teal-700 dark:text-teal-500 mb-2">{{ $volunteersCount ?? '' }}</dd>
              <dt class="text-sm font-medium text-gray-700 dark:text-gray-400">Colaboradores</dt>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>


@push('scripts')
<script @cspNonce type="module">
  const counterValues = {
    lostCount: {{ $lostCount ?? 0 }},
    foundCount: {{ $foundCount ?? 0 }},
    seenCount: {{ $seenCount ?? 0 }},
    reunitedCount: {{ $reunitedCount ?? 0 }},
    usersCount: {{ $usersCount ?? 0 }},
    volunteersCount: {{ $volunteersCount ?? 0 }},
  };

  const startCounters = () => {
    const section = document.getElementById('countersSection');

    if (!section || typeof window.CountUp !== 'function') {
      return;
    }

    const options = { duration: 2.5, useEasing: true };
    const counters = Object.entries(counterValues)
      .filter(([id]) => document.getElementById(id))
      .map(([id, value]) => new window.CountUp(id, value, options));

    let hasStarted = false;

    const observer = new IntersectionObserver((entries) => {
      entries.forEach(entry => {
        if (entry.isIntersecting && !hasStarted) {
          counters.forEach(counter => counter.start());
          hasStarted = true;
        }
      });
    }, { root: null, rootMargin: '0px', threshold: 0.15 });

    observer.observe(section);
  };

  if (window.appGlobalsReady) {
    startCounters();
  } else {
    document.addEventListener('app:globals-ready', startCounters, { once: true });
  }
</script>
@endpush
