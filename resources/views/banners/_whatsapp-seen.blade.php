<div
  x-data="{ show: true }"
  x-init="if (show) { $el.classList.remove('hidden'); }"
  x-show="show"
  class="bg-blue-700 relative hidden"
>
  <div class="px-6 py-24 sm:px-6 sm:py-24 lg:px-8">
    <div class="mx-auto max-w-2xl text-center">
      <button
        @click="show = false;"
        class="absolute top-4 right-4 text-white bg-transparent border-0 text-2xl font-bold"
      >
        &times;
      </button>
      <svg class="h-16 w-16 text-white inline text-center mb-2" xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 16 16">
        <path d="M13.601 2.326A7.85 7.85 0 0 0 7.994 0C3.627 0 .068 3.558.064 7.926c0 1.399.366 2.76 1.057 3.965L0 16l4.204-1.102a7.9 7.9 0 0 0 3.79.965h.004c4.368 0 7.926-3.558 7.93-7.93A7.9 7.9 0 0 0 13.6 2.326zM7.994 14.521a6.6 6.6 0 0 1-3.356-.92l-.24-.144-2.494.654.666-2.433-.156-.251a6.56 6.56 0 0 1-1.007-3.505c0-3.626 2.957-6.584 6.591-6.584a6.56 6.56 0 0 1 4.66 1.931 6.56 6.56 0 0 1 1.928 4.66c-.004 3.639-2.961 6.592-6.592 6.592m3.615-4.934c-.197-.099-1.17-.578-1.353-.646-.182-.065-.315-.099-.445.099-.133.197-.513.646-.627.775-.114.133-.232.148-.43.05-.197-.1-.836-.308-1.592-.985-.59-.525-.985-1.175-1.103-1.372-.114-.198-.011-.304.088-.403.087-.088.197-.232.296-.346.1-.114.133-.198.198-.33.065-.134.034-.248-.015-.347-.05-.099-.445-1.076-.612-1.47-.16-.389-.323-.335-.445-.34-.114-.007-.247-.007-.38-.007a.73.73 0 0 0-.529.247c-.182.198-.691.677-.691 1.654s.71 1.916.81 2.049c.098.133 1.394 2.132 3.383 2.992.47.205.84.326 1.129.418.475.152.904.129 1.246.08.38-.058 1.171-.48 1.338-.943.164-.464.164-.86.114-.943-.049-.084-.182-.133-.38-.232"/>
      </svg>
      <h2 class="text-3xl font-bold tracking-tight text-white sm:text-4xl my-3">
        Consulta Inmediata vía WhatsApp
      </h2>
      <h3 class="text-md font-bold tracking-tight text-white sm:text-md my-3">
        ¡ Sólo para mascotas avistadas en el momento !
      </h3>
      <p class="mx-auto mt-6 max-w-xl text-lg leading-8 text-blue-200">
        Si estás con una mascota perdida en la calle y necesitás que te ayudemos haciendo una búsqueda rápida para ver si identificamos el contacto de su familia, envianos un WhatsApp. Servicio comunitario gratuito sujeto a disponibilidad. Si no respondemos en 5 minutos, por favor ingresala al formulario.
      </p>
      <div class="mt-10 flex items-center justify-center gap-x-6">
        <a
          href="{{ $whatsAppLink }}"
          target="_blank"
          class="rounded-md bg-white px-3.5 py-2.5 text-sm font-semibold text-blue-600 shadow-sm hover:bg-blue-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white"
        >
          Consultar mascota avistada por WhatsApp
        </a>
      </div>
    </div>
  </div>
</div>
