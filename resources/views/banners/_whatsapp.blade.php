<div
  x-data="{ show: true }"
  x-init="if (show) { $el.classList.remove('hidden'); }"
  x-show="show"
  class="bg-emerald-700 relative hidden"
>
  <div class="px-6 py-24 sm:px-6 sm:py-24 lg:px-8">
    <div class="mx-auto max-w-2xl text-center">
      <button
        @click="show = false;"
        class="absolute top-4 right-4 text-white bg-transparent border-0 text-2xl font-bold"
      >
        &times;
      </button>
      <svg class="h-16 w-16 text-white inline text-center mb-2" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 8.511c.884.284 1.5 1.128 1.5 2.097v4.286c0 1.136-.847 2.1-1.98 2.193-.34.027-.68.052-1.02.072v3.091l-3-3c-1.354 0-2.694-.055-4.02-.163a2.115 2.115 0 0 1-.825-.242m9.345-8.334a2.126 2.126 0 0 0-.476-.095 48.64 48.64 0 0 0-8.048 0c-1.131.094-1.976 1.057-1.976 2.192v4.286c0 .837.46 1.58 1.155 1.951m9.345-8.334V6.637c0-1.621-1.152-3.026-2.76-3.235A48.455 48.455 0 0 0 11.25 3c-2.115 0-4.198.137-6.24.402-1.608.209-2.76 1.614-2.76 3.235v6.226c0 1.621 1.152 3.026 2.76 3.235.577.075 1.157.14 1.74.194V21l4.155-4.155" />
      </svg>
      <h2 class="text-3xl font-bold tracking-tight text-white sm:text-4xl">
        WhatsApp de Contacto
      </h2>
      <p class="mx-auto mt-6 max-w-xl text-lg leading-8 text-emerald-200">
        +{{ config('biz.whatsapp_support_phone') }}
      </p>
      <div class="mt-10 flex items-center justify-center gap-x-6">
        <a
          href="{{ $whatsAppLink }}"
          class="rounded-md bg-white px-3.5 py-2.5 text-sm font-semibold text-emerald-600 shadow-sm hover:bg-emerald-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white"
        >
          Enviar Mensaje
        </a>
      </div>
    </div>
  </div>
</div>
