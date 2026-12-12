@php
    $calcosController = app(\App\Http\Controllers\Store\CalcosController::class);
    $calcosImages = $calcosController->getCalcosImages();
    $whatsAppLink = app(\App\Utils\WhatsApp\WhatsAppLinkGenerator::class)->generateLink(
        config('biz.whatsapp_support_phone'),
        'Hola! Me interesan las calcos adhesivas de Misión Mascota.'
    );
@endphp

@if(count($calcosImages) > 0)
<div
    x-data="{ show: true, active: 0, total: {{ count($calcosImages) }} }"
    x-init="setInterval(() => active = (active + 1) % total, 3000); if (show) { $el.classList.remove('hidden'); }"
    x-show="show"
    class="bg-gradient-to-br from-orange-500 via-orange-600 to-amber-600 relative hidden"
>
    <button
        @click="show = false;"
        class="absolute top-3 right-3 z-10 text-white/80 hover:text-white bg-black/20 hover:bg-black/30 rounded-full w-8 h-8 flex items-center justify-center transition-colors duration-200"
        aria-label="Cerrar"
    >
        &times;
    </button>

    <div class="px-6 py-12 sm:px-6 sm:py-16 lg:px-8">
        <div class="mx-auto max-w-2xl text-center">

            {{-- Image Slider --}}
            <div class="relative w-64 h-64 sm:w-72 sm:h-72 mx-auto mb-8 rounded-xl overflow-hidden shadow-2xl border-4 border-white/30">
                @foreach($calcosImages as $index => $imageUrl)
                    <img
                        src="{{ $imageUrl }}"
                        x-show="active === {{ $index }}"
                        x-transition:enter="transition ease-out duration-500"
                        x-transition:enter-start="opacity-0 scale-95"
                        x-transition:enter-end="opacity-100 scale-100"
                        x-transition:leave="transition ease-in duration-300"
                        x-transition:leave-start="opacity-100 scale-100"
                        x-transition:leave-end="opacity-0 scale-95"
                        class="absolute inset-0 w-full h-full object-cover"
                        alt="Calco adhesiva Misión Mascota"
                    >
                @endforeach
            </div>

            {{-- Dot Indicators --}}
            @if(count($calcosImages) > 1)
            <div class="flex justify-center gap-2 mb-6">
                @foreach($calcosImages as $index => $imageUrl)
                    <div
                        class="h-2 rounded-full cursor-pointer transition-all duration-300"
                        :class="active === {{ $index }} ? 'w-8 bg-white' : 'w-2 bg-white/40 hover:bg-white/60'"
                        @click="active = {{ $index }}"
                    ></div>
                @endforeach
            </div>
            @endif

            <h2 class="text-2xl sm:text-3xl font-bold tracking-tight text-white">
                Calcos Adhesivas Misión Mascota
            </h2>
            <p class="mx-auto mt-4 max-w-xl text-base sm:text-lg leading-7 text-orange-100">
                Para <strong class="text-white">veterinarias, petshops, locales pet friendly y autos</strong>.
                Con tu compra ayudás a difundir la plataforma y a que más mascotas vuelvan a casa.
            </p>
            <p class="mx-auto mt-2 max-w-xl text-sm leading-6 text-orange-200">
                Mandanos la foto de tu calco pegada y te hacemos una mención de agradecimiento en nuestro Instagram.
            </p>

            <div class="mt-8 flex flex-col sm:flex-row items-center justify-center gap-4">
                <a
                    href="{{ $whatsAppLink }}"
                    target="_blank"
                    rel="noopener"
                    class="inline-flex items-center gap-2 rounded-full bg-green-500 hover:bg-green-600 px-6 py-3 text-base font-bold text-white shadow-lg hover:shadow-xl transition-all duration-300 transform hover:-translate-y-0.5"
                >
                    <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                    Pedí tus calcos
                </a>
                <a
                    href="{{ route('store.calcos.index') }}"
                    class="inline-flex items-center gap-2 rounded-full bg-white/20 hover:bg-white/30 backdrop-blur-sm px-6 py-3 text-base font-semibold text-white shadow-md hover:shadow-lg transition-all duration-300"
                >
                    Conocé más
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/></svg>
                </a>
            </div>
        </div>
    </div>
</div>
@endif
