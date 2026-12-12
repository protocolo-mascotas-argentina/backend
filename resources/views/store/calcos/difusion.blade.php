@extends('layouts.landing')

@section('content')

@include('landing.header')

<div class="bg-white dark:bg-gray-900">

    {{-- Hero --}}
    <div class="bg-gradient-to-br from-orange-500 via-orange-600 to-amber-600 py-16 sm:py-24">
        <div class="mx-auto max-w-5xl px-6 lg:px-8">
            <p class="font-mono text-xs uppercase tracking-[0.25em] text-orange-100">Difusión barrial</p>
            <h1 class="mt-4 text-3xl font-extrabold leading-tight tracking-tight text-white sm:text-4xl lg:text-5xl">
                Llevá las calcos<br><span class="text-orange-200">a tu barrio</span>
            </h1>
            <p class="mt-6 max-w-2xl text-lg leading-relaxed text-orange-50">
                Una calco en la vidriera de la veterinaria o el petshop de la esquina hace que, el día que alguien pierda
                o encuentre una mascota, sepa dónde buscar. Acá te contamos cómo ofrecerlas, dónde sí y dónde no.
            </p>
            <div class="mt-8 flex flex-wrap items-center gap-4">
                <a href="#sumarte" class="inline-flex items-center gap-2 rounded-full bg-white px-7 py-3.5 font-bold text-orange-700 shadow-xl transition hover:-translate-y-0.5 hover:bg-orange-50">
                    {{ $difusor ? 'Ver mi panel de difusión' : 'Quiero sumarme' }}
                </a>
                <a href="#guia" class="font-semibold text-white hover:underline">Leer la guía</a>
            </div>
        </div>
    </div>

    {{-- How it works --}}
    <div class="border-b border-gray-200 bg-gray-50 py-14 dark:border-gray-800 dark:bg-gray-800/50">
        <ol class="mx-auto grid max-w-5xl gap-8 px-6 sm:grid-cols-4 lg:px-8">
            <li>
                <span class="font-mono text-3xl font-bold text-orange-600 dark:text-orange-400">01</span>
                <p class="mt-2 font-bold text-gray-900 dark:text-white">Conseguí calcos</p>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">
                    Con un <a href="{{ route('store.calcos.index') }}" class="font-semibold text-orange-700 hover:underline dark:text-orange-400">pack</a>
                    o imprimiéndolas con los <a href="{{ route('store.calcos.print') }}" class="font-semibold text-orange-700 hover:underline dark:text-orange-400">archivos oficiales</a>.
                </p>
            </li>
            <li>
                <span class="font-mono text-3xl font-bold text-orange-600 dark:text-orange-400">02</span>
                <p class="mt-2 font-bold text-gray-900 dark:text-white">Ofrecelas</p>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">Entrá a los locales de tu zona con la guía de abajo. Siempre con permiso.</p>
            </li>
            <li>
                <span class="font-mono text-3xl font-bold text-orange-600 dark:text-orange-400">03</span>
                <p class="mt-2 font-bold text-gray-900 dark:text-white">Pegala bien</p>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">En la vidriera, a la altura de los ojos y donde se vea desde la vereda.</p>
            </li>
            <li>
                <span class="font-mono text-3xl font-bold text-orange-600 dark:text-orange-400">04</span>
                <p class="mt-2 font-bold text-gray-900 dark:text-white">Registrá el local</p>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">Así contamos los puntos de difusión y le agradecemos en redes.</p>
                <a href="{{ route('store.calcos.difusion.venues.create') }}" class="mt-2 inline-block text-sm font-semibold text-orange-700 hover:underline dark:text-orange-400">Registrar un local</a>
            </li>
        </ol>
    </div>

    {{-- Field guide --}}
    <div id="guia" class="scroll-mt-24 py-16 sm:py-20">
        <div class="mx-auto grid max-w-5xl gap-12 px-6 lg:grid-cols-2 lg:px-8">
            <div>
                <h2 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white sm:text-3xl">Qué decir al entrar</h2>
                <blockquote class="mt-6 rounded-2xl border-l-4 border-orange-500 bg-orange-50 p-6 text-lg leading-relaxed text-gray-800 dark:bg-orange-950/30 dark:text-gray-100">
                    «Hola, colaboro con Misión Mascota, un sitio gratuito donde se publican mascotas perdidas y encontradas
                    de todo el país. ¿Te puedo dejar una calco para la vidriera? Así quien pierda o encuentre una mascota
                    sabe dónde buscar.»
                </blockquote>
                <p class="mt-4 text-sm text-gray-500 dark:text-gray-400">Corto y sin apuro. Si el responsable no está, volvé otro día: la calco va con su permiso.</p>
            </div>

            <div>
                <h2 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white sm:text-3xl">Lo que te van a preguntar</h2>
                <dl class="mt-6 flex flex-col gap-5">
                    <div>
                        <dt class="font-semibold text-gray-900 dark:text-white">¿Cuesta algo?</dt>
                        <dd class="mt-1 text-gray-600 dark:text-gray-300">No. No se cobra ni se paga nada: ni al local ni a quien la pega.</dd>
                    </div>
                    <div>
                        <dt class="font-semibold text-gray-900 dark:text-white">¿Tengo que hacer algo si alguien trae un animal?</dt>
                        <dd class="mt-1 text-gray-600 dark:text-gray-300">No. La calco muestra el sitio; el local no recibe animales ni es punto de contacto. Si quieren ayudar, pueden sugerir publicarlo en {{ config('biz.site_host') }}.</dd>
                    </div>
                    <div>
                        <dt class="font-semibold text-gray-900 dark:text-white">¿Quiénes son?</dt>
                        <dd class="mt-1 text-gray-600 dark:text-gray-300">Una red solidaria que centraliza las publicaciones de mascotas perdidas, encontradas y avistadas, y las compara para ayudar a que vuelvan a casa. Pueden verlo en {{ config('biz.site_host') }}.</dd>
                    </div>
                </dl>
            </div>
        </div>
    </div>

    {{-- Where --}}
    <div class="bg-gray-50 py-16 dark:bg-gray-800/50">
        <div class="mx-auto max-w-5xl px-6 lg:px-8">
            <h2 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white sm:text-3xl">Dónde sí, dónde consultar y dónde nunca</h2>
            <div class="mt-8 grid gap-6 md:grid-cols-3">
                <div class="rounded-2xl border border-emerald-200 bg-white p-6 dark:border-emerald-900 dark:bg-gray-900">
                    <p class="font-bold text-emerald-700 dark:text-emerald-400">Sí, con permiso del responsable</p>
                    <ul class="mt-3 flex flex-col gap-2 text-sm text-gray-700 dark:text-gray-300">
                        <li>Veterinarias</li>
                        <li>Petshops</li>
                        <li>Locales pet friendly (cafés, tiendas, etc.)</li>
                        <li>Tu auto, moto o bici</li>
                    </ul>
                </div>
                <div class="rounded-2xl border border-amber-200 bg-white p-6 dark:border-amber-900 dark:bg-gray-900">
                    <p class="font-bold text-amber-700 dark:text-amber-400">Consultanos antes</p>
                    <p class="mt-3 text-sm text-gray-700 dark:text-gray-300">Otros servicios para mascotas (peluquerías, paseadores, guarderías, criaderos) u otro tipo de lugar.</p>
                    <a href="{{ $whatsAppLinkConsulta }}" target="_blank" rel="noopener" class="mt-3 inline-block text-sm font-semibold text-amber-700 hover:underline dark:text-amber-400">Consultar por WhatsApp</a>
                </div>
                <div class="rounded-2xl border border-red-200 bg-white p-6 dark:border-red-900 dark:bg-gray-900">
                    <p class="font-bold text-red-700 dark:text-red-400">Nunca</p>
                    <ul class="mt-3 flex flex-col gap-2 text-sm text-gray-700 dark:text-gray-300">
                        <li>En espacio público: postes, paredes, carteles, paradas</li>
                        <li>En un local sin el permiso de su responsable</li>
                        <li>Encima de otras calcos o afiches</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    {{-- What we give, what we don't --}}
    <div class="py-16 sm:py-20">
        <div class="mx-auto grid max-w-5xl gap-10 px-6 lg:grid-cols-2 lg:px-8">
            <div>
                <h2 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white">Lo que te damos</h2>
                <ul class="mt-6 flex flex-col gap-3 text-gray-700 dark:text-gray-300">
                    <li class="flex gap-3"><span class="text-emerald-600" aria-hidden="true">✓</span> Esta guía y un email con lo esencial al sumarte.</li>
                    <li class="flex gap-3"><span class="text-emerald-600" aria-hidden="true">✓</span> Un agradecimiento en redes a cada local que registres.</li>
                    <li class="flex gap-3"><span class="text-emerald-600" aria-hidden="true">✓</span> Que el local quede registrado como punto de difusión de Misión Mascota.</li>
                    <li class="flex gap-3"><span class="text-emerald-600" aria-hidden="true">✓</span> Si estás en una zona sin cobertura, contanos que necesitás calcos: vemos cada caso según las que tengamos.</li>
                </ul>
            </div>
            <div>
                <h2 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white">Lo que no</h2>
                <ul class="mt-6 flex flex-col gap-3 text-gray-700 dark:text-gray-300">
                    <li class="flex gap-3"><span class="text-red-600" aria-hidden="true">✕</span> No hay pago, comisión ni reintegro: ni para vos ni para el local.</li>
                    <li class="flex gap-3"><span class="text-red-600" aria-hidden="true">✕</span> No hay exclusividad: el local puede tener otras calcos o programas.</li>
                    <li class="flex gap-3"><span class="text-red-600" aria-hidden="true">✕</span> El local no pasa a ser sponsor ni socio, y la calco no avala la calidad del local.</li>
                    <li class="flex gap-3"><span class="text-red-600" aria-hidden="true">✕</span> El local no recibe animales encontrados ni es punto de contacto.</li>
                    <li class="flex gap-3"><span class="text-red-600" aria-hidden="true">✕</span> No hablás en nombre de Misión Mascota con la prensa, no cobrás dinero, no prometés reencuentros ni compartís datos de nadie.</li>
                    <li class="flex gap-3"><span class="text-red-600" aria-hidden="true">✕</span> Nada de espacio público ni de lugares sin permiso.</li>
                    <li class="flex gap-3"><span class="text-red-600" aria-hidden="true">✕</span> Solo calcos de los packs o de los archivos oficiales, sin modificar.</li>
                </ul>
            </div>
        </div>
        <p class="mx-auto mt-10 max-w-5xl px-6 text-sm text-gray-500 lg:px-8 dark:text-gray-400">
            Si al local le interesa sumarse como sponsor de su zona, que nos
            <a href="{{ $whatsAppLinkSponsor }}" target="_blank" rel="noopener" class="font-semibold text-orange-700 hover:underline dark:text-orange-400">escriba</a>.
            Vos no tenés que venderle nada.
        </p>
    </div>

    {{-- Shop owners --}}
    <div class="border-y border-gray-200 bg-white py-10 dark:border-gray-800 dark:bg-gray-900">
        <div class="mx-auto flex max-w-5xl flex-col items-start gap-4 px-6 sm:flex-row sm:items-center lg:px-8">
            <div class="flex-1">
                <p class="text-lg font-bold text-gray-900 dark:text-white">¿Tenés un local con nuestra calco?</p>
                <p class="text-gray-600 dark:text-gray-300">Registralo vos mismo y te lo agradecemos en redes.</p>
            </div>
            <a href="{{ route('store.calcos.difusion.venues.create') }}" class="rounded-full bg-gray-900 px-6 py-3 font-semibold text-white transition hover:bg-gray-700 dark:bg-white dark:text-gray-900 dark:hover:bg-gray-200">Registrar mi local</a>
        </div>
    </div>

    {{-- Sign up / panel --}}
    <div id="sumarte" class="scroll-mt-24 bg-gradient-to-br from-orange-50 to-amber-50 py-16 dark:from-gray-800 dark:to-gray-800">
        <div class="mx-auto max-w-3xl px-6 lg:px-8">
            @if(session('difusion'))
                <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-emerald-900 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-100" role="status">
                    {{ session('difusion') }}
                </div>
            @endif

            <h2 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white sm:text-3xl">
                {{ $difusor ? 'Tu difusión' : 'Sumate como difusor/a' }}
            </h2>
            <p class="mt-2 text-gray-600 dark:text-gray-300">
                {{ $difusor
                    ? 'Estás anotado/a en '.$difusor->area().'. Gracias por llevar las calcos a tu barrio.'
                    : 'Contanos tu zona para saber dónde hay difusión. Nunca pedimos tu dirección.' }}
            </p>

            @guest
                <a href="{{ route('store.calcos.difusion.join') }}" class="mt-6 inline-flex rounded-full bg-orange-600 px-7 py-3 font-semibold text-white transition hover:bg-orange-700">
                    Iniciá sesión para sumarte
                </a>
            @else
                <form method="POST" action="{{ route('store.calcos.difusion.difusor.store') }}" class="mt-6 grid gap-4 rounded-2xl border border-orange-200 bg-white p-6 sm:grid-cols-2 dark:border-gray-700 dark:bg-gray-900">
                    @csrf
                    @if($errors->any())
                        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 sm:col-span-2 dark:border-red-900 dark:bg-red-950/40 dark:text-red-200" role="alert">
                            @foreach($errors->all() as $error)
                                <p>{{ $error }}</p>
                            @endforeach
                        </div>
                    @endif
                    <label class="block">
                        <span class="font-semibold text-gray-900 dark:text-white">Barrio o esquina cercana</span>
                        <input type="text" name="zone" required maxlength="120" value="{{ old('zone', $difusor?->zone) }}" placeholder="Ej.: Villa Crespo"
                               class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900">
                    </label>
                    <label class="block">
                        <span class="font-semibold text-gray-900 dark:text-white">Localidad</span>
                        <input type="text" name="city" required maxlength="120" value="{{ old('city', $difusor?->city) }}" placeholder="Ej.: CABA"
                               class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900">
                    </label>
                    <label class="block">
                        <span class="font-semibold text-gray-900 dark:text-white">Provincia</span>
                        <select name="province" required class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900">
                            <option value="">Elegí una provincia</option>
                            @foreach($provinces as $province)
                                <option value="{{ $province }}" @selected(old('province', $difusor?->province) === $province)>{{ $province }}</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="block">
                        <span class="font-semibold text-gray-900 dark:text-white">Teléfono <span class="font-normal text-gray-500">(opcional)</span></span>
                        <input type="tel" name="phone" maxlength="30" value="{{ old('phone', $difusor?->phone) }}" placeholder="11 1234 5678"
                               class="mt-1 block w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900">
                    </label>
                    <label class="flex items-start gap-2 sm:col-span-2">
                        <input type="hidden" name="needs_calcos" value="0">
                        <input type="checkbox" name="needs_calcos" value="1" @checked(old('needs_calcos', $difusor?->needs_calcos))
                               class="mt-1 rounded border-gray-300 text-orange-600 focus:ring-orange-500 dark:border-gray-600 dark:bg-gray-900">
                        <span class="text-gray-700 dark:text-gray-300">Necesito calcos: estoy en una zona sin cobertura y no puedo comprar un pack.</span>
                    </label>
                    <div class="sm:col-span-2">
                        <button type="submit" class="rounded-full bg-orange-600 px-7 py-3 font-semibold text-white transition hover:bg-orange-700">
                            {{ $difusor ? 'Guardar cambios' : 'Quiero sumarme' }}
                        </button>
                    </div>
                </form>

                <div class="mt-8">
                    <div class="flex flex-wrap items-center gap-3">
                        <h3 class="flex-1 text-lg font-bold text-gray-900 dark:text-white">Locales que registraste</h3>
                        <a href="{{ route('store.calcos.difusion.venues.create') }}" class="rounded-full border border-orange-300 px-5 py-2 text-sm font-semibold text-orange-700 transition hover:bg-orange-100 dark:border-orange-700 dark:text-orange-300 dark:hover:bg-orange-900/30">
                            Registrar un local
                        </a>
                    </div>
                    @forelse($venues as $venue)
                        <div class="mt-3 flex flex-wrap items-center gap-3 rounded-xl border border-orange-200 bg-white px-4 py-3 text-sm dark:border-gray-700 dark:bg-gray-900">
                            <p class="flex-1 font-semibold text-gray-900 dark:text-white">{{ $venue->name }} <span class="font-normal text-gray-500 dark:text-gray-400">· {{ $venue->city }} · {{ $venue->created_at->format('d/m/Y') }}</span></p>
                            @if($venue->thanked_at)
                                <span class="rounded-full bg-emerald-100 px-2 py-0.5 text-xs font-semibold text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-200">Agradecido en redes</span>
                            @endif
                        </div>
                    @empty
                        <p class="mt-3 text-sm text-gray-500 dark:text-gray-400">Todavía no registraste locales.</p>
                    @endforelse
                </div>

                @if($difusor)
                    <form method="POST" action="{{ route('store.calcos.difusion.difusor.destroy') }}" class="mt-6">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-sm text-gray-500 underline hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">Dejar de participar</button>
                    </form>
                @endif
            @endguest
        </div>
    </div>

</div>

@endsection
