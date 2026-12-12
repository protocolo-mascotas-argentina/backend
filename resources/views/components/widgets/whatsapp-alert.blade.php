<div
    x-data="{ show: true }"
    x-init="if (show) { $el.classList.remove('hidden'); }"
    x-show="show"
    class="bg-emerald-700 relative hidden"
>
    <div class="mt-4 px-6 py-6 sm:px-6 sm:py-6 lg:px-8">
        <div class="mx-auto max-w-2xl text-center">
            <button
                @click="show = false;"
                class="absolute top-4 right-4 text-white bg-transparent border-0 text-2xl font-bold"
            >
                &times;
            </button>
            <svg class="h-12 w-12 mr-4 inline" height="800" width="800" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 58 58" xml:space="preserve"><path style="fill:#2cb742" d="m0 58 4.988-14.963C2.457 38.78 1 33.812 1 28.5 1 12.76 13.76 0 29.5 0S58 12.76 58 28.5 45.24 57 29.5 57c-4.789 0-9.299-1.187-13.26-3.273L0 58z"/><path style="fill:#fff" d="M47.683 37.985c-1.316-2.487-6.169-5.331-6.169-5.331-1.098-.626-2.423-.696-3.049.42 0 0-1.577 1.891-1.978 2.163-1.832 1.241-3.529 1.193-5.242-.52l-3.981-3.981-3.981-3.981c-1.713-1.713-1.761-3.41-.52-5.242.272-.401 2.163-1.978 2.163-1.978 1.116-.627 1.046-1.951.42-3.049 0 0-2.844-4.853-5.331-6.169-1.058-.56-2.357-.364-3.203.482l-1.758 1.758c-5.577 5.577-2.831 11.873 2.746 17.45l5.097 5.097 5.097 5.097c5.577 5.577 11.873 8.323 17.45 2.746l1.758-1.758c.846-.848 1.041-2.147.481-3.204z"/></svg>
            <h2 class="text-3xl font-bold tracking-tight text-white sm:text-4xl my-3">
                {{ $title }}
            </h2>
            <h3 class="text-md font-bold tracking-tight text-white sm:text-md my-3">
                {{ $text }}
            </h3>
            <div>
              <p class="font-semibold mb-1 text-white">¿Por qué está bueno que agendes nuestro WhatsApp?</p>
              <ul class="list-disc list-inside space-y-1 text-white">
                <li>Es la forma más rápida y directa de hablar con nosotros.</li>
                <li>Usamos nuestro WhatsApp como medio primario para contactarte.</li>
                <li>Si te tenemos que escribir para seguir tu caso, lo hacemos por ahí.</li>
              </ul>
              <p class="mt-3 text-white">Agendanos así estamos conectados cuando más se necesita.</p>
              <p class="mt-3 text-white text-4xl font-bold">{{ $phone ?? '' }}</p>
            </div>
            <div class="mt-10 flex items-center justify-center gap-x-6">
                <a
                    href="{{ $whatsAppLink }}"
                    target="_blank"
                    class="rounded-md bg-white px-3.5 py-2.5 text-sm font-semibold text-emerald-600 shadow-sm hover:bg-emerald-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white"
                >
                    Enviar WhatsApp
                </a>
            </div>
        </div>
    </div>
</div>
