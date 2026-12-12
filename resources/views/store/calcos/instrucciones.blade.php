@extends('layouts.landing')

@section('content')

@include('landing.header')

<div class="bg-white dark:bg-gray-900">

    {{-- Hero Section --}}
    <div class="bg-gradient-to-br from-teal-600 via-teal-700 to-emerald-700 py-16 sm:py-24">
        <div class="mx-auto max-w-7xl px-6 lg:px-8">
            <div class="mx-auto max-w-3xl text-center">
                <h1 class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-white tracking-tight leading-tight">
                    Ya tengo mis calcos<br>
                    <span class="text-teal-200">y ahora?</span>
                </h1>
                <p class="mt-6 text-lg sm:text-xl text-teal-100 leading-relaxed max-w-2xl mx-auto">
                    Gracias por sumarte a esta causa. Acá te contamos cómo sacarle el máximo provecho a tus calcos
                    y cómo colaborar para que más mascotas vuelvan a casa.
                </p>
            </div>
        </div>
    </div>

    {{-- Mission of the stickers --}}
    <div class="py-16 sm:py-24 bg-gray-50 dark:bg-gray-800">
        <div class="mx-auto max-w-7xl px-6 lg:px-8">
            <div class="mx-auto max-w-3xl">
                <h2 class="text-3xl font-bold tracking-tight text-gray-900 dark:text-white sm:text-4xl text-center mb-8">
                    El propósito de las calcos
                </h2>

                <div class="space-y-6 text-lg text-gray-700 dark:text-gray-300 leading-relaxed">
                    <p>
                        Cada calco de Misión Mascota tiene un objetivo claro:
                        <strong class="text-gray-900 dark:text-white">dar a conocer que existe un lugar centralizado donde publicar mascotas perdidas</strong>
                        para mejorar la búsqueda, y que quienes se cruzan con una mascota perdida en la calle
                        pueden <strong class="text-gray-900 dark:text-white">reportar avistamientos de forma fácil y efectiva desde su celular</strong>.
                    </p>
                    <p>
                        Cuando alguien ve tu calco en una veterinaria, petshop o local pet friendly,
                        está recibiendo información valiosa que puede marcar la diferencia si alguna vez
                        se cruza con una mascota que necesita volver a casa.
                    </p>
                </div>
            </div>
        </div>
    </div>

    {{-- Numbered stickers & registration --}}
    <div class="py-16 sm:py-24 bg-white dark:bg-gray-900">
        <div class="mx-auto max-w-7xl px-6 lg:px-8">
            <div class="mx-auto max-w-3xl">
                <h2 class="text-3xl font-bold tracking-tight text-gray-900 dark:text-white sm:text-4xl text-center mb-8">
                    Tus calcos vienen numeradas
                </h2>

                <div class="bg-teal-50 dark:bg-teal-900/30 rounded-2xl p-8 border border-teal-200 dark:border-teal-700 mb-8">
                    <p class="text-lg text-gray-700 dark:text-gray-300 leading-relaxed mb-6">
                        Cada calco tiene un <strong class="text-gray-900 dark:text-white">número único</strong>.
                        Cuando pegues una calco en un local, registralo desde el formulario con estos datos:
                    </p>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <div class="bg-white dark:bg-gray-800 rounded-xl p-5 shadow-sm text-center">
                            <div class="w-10 h-10 bg-teal-100 dark:bg-teal-800 rounded-full flex items-center justify-center mx-auto mb-3">
                                <span class="text-lg font-bold text-teal-700 dark:text-teal-300">#</span>
                            </div>
                            <h4 class="font-bold text-gray-900 dark:text-white text-sm">Número de calco</h4>
                        </div>

                        <div class="bg-white dark:bg-gray-800 rounded-xl p-5 shadow-sm text-center">
                            <div class="w-10 h-10 bg-teal-100 dark:bg-teal-800 rounded-full flex items-center justify-center mx-auto mb-3">
                                <svg class="w-5 h-5 text-teal-700 dark:text-teal-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                            </div>
                            <h4 class="font-bold text-gray-900 dark:text-white text-sm">Nombre del local</h4>
                        </div>

                        <div class="bg-white dark:bg-gray-800 rounded-xl p-5 shadow-sm text-center">
                            <div class="w-10 h-10 bg-teal-100 dark:bg-teal-800 rounded-full flex items-center justify-center mx-auto mb-3">
                                <svg class="w-5 h-5 text-teal-700 dark:text-teal-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            </div>
                            <h4 class="font-bold text-gray-900 dark:text-white text-sm">Ubicación / zona</h4>
                        </div>

                        <div class="bg-white dark:bg-gray-800 rounded-xl p-5 shadow-sm text-center">
                            <div class="w-10 h-10 bg-teal-100 dark:bg-teal-800 rounded-full flex items-center justify-center mx-auto mb-3">
                                <svg class="w-5 h-5 text-teal-700 dark:text-teal-300" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2.163c3.204 0 3.584.012 4.85.07 3.252.148 4.771 1.691 4.919 4.919.058 1.265.069 1.645.069 4.849 0 3.205-.012 3.584-.069 4.849-.149 3.225-1.664 4.771-4.919 4.919-1.266.058-1.644.07-4.85.07-3.204 0-3.584-.012-4.849-.07-3.26-.149-4.771-1.699-4.919-4.92-.058-1.265-.07-1.644-.07-4.849 0-3.204.013-3.583.07-4.849.149-3.227 1.664-4.771 4.919-4.919 1.266-.057 1.645-.069 4.849-.069zM12 0C8.741 0 8.333.014 7.053.072 2.695.272.273 2.69.073 7.052.014 8.333 0 8.741 0 12c0 3.259.014 3.668.072 4.948.2 4.358 2.618 6.78 6.98 6.98C8.333 23.986 8.741 24 12 24c3.259 0 3.668-.014 4.948-.072 4.354-.2 6.782-2.618 6.979-6.98.059-1.28.073-1.689.073-4.948 0-3.259-.014-3.667-.072-4.947-.196-4.354-2.617-6.78-6.979-6.98C15.668.014 15.259 0 12 0zm0 5.838a6.162 6.162 0 100 12.324 6.162 6.162 0 000-12.324zM12 16a4 4 0 110-8 4 4 0 010 8zm6.406-11.845a1.44 1.44 0 100 2.881 1.44 1.44 0 000-2.881z"/></svg>
                            </div>
                            <h4 class="font-bold text-gray-900 dark:text-white text-sm">Instagram o Facebook</h4>
                        </div>
                    </div>

                    <p class="mt-6 text-gray-600 dark:text-gray-400 text-sm">
                        Esto nos permite llevar un registro de los puntos de difusión y hacerles una mención de agradecimiento
                        a los locales colaboradores en nuestras redes.
                    </p>
                </div>

                <div class="text-center">
                    <a
                        href="{{ route('store.calcos.difusion.venues.create') }}"
                        class="inline-flex items-center gap-3 rounded-full bg-teal-600 hover:bg-teal-700 px-8 py-4 text-lg font-bold text-white shadow-xl hover:shadow-2xl transition-all duration-300 transform hover:-translate-y-1"
                    >
                        Registrar un local donde pegué mi calco
                    </a>
                    <p class="mt-4 text-sm text-gray-500 dark:text-gray-400">
                        ¿Querés llevar calcos a más comercios? Mirá la
                        <a href="{{ route('store.calcos.difusion') }}" class="font-semibold text-teal-600 hover:underline dark:text-teal-400">guía de difusión</a>.
                        Para consultas, <a href="{{ $whatsAppLinkRegistrar }}" target="_blank" rel="noopener" class="font-semibold text-teal-600 hover:underline dark:text-teal-400">escribinos por WhatsApp</a>.
                    </p>
                </div>
            </div>
        </div>
    </div>

    {{-- Where to place stickers --}}
    <div class="py-16 sm:py-24 bg-gray-50 dark:bg-gray-800">
        <div class="mx-auto max-w-7xl px-6 lg:px-8">
            <div class="mx-auto max-w-3xl">
                <h2 class="text-3xl font-bold tracking-tight text-gray-900 dark:text-white sm:text-4xl text-center mb-4">
                    Dónde pegar las calcos
                </h2>
                <p class="text-center text-lg text-gray-600 dark:text-gray-300 mb-12">
                    El uso de las calcos debe ser <strong class="text-gray-900 dark:text-white">responsable y respetuoso con la causa</strong>.
                </p>

                <div class="grid grid-cols-1 gap-8 sm:grid-cols-2">
                    {{-- Allowed --}}
                    <div class="bg-white dark:bg-gray-700 rounded-2xl p-8 shadow-lg border-2 border-green-200 dark:border-green-700">
                        <div class="flex items-center gap-3 mb-6">
                            <div class="w-10 h-10 bg-green-100 dark:bg-green-900 rounded-full flex items-center justify-center">
                                <svg class="w-6 h-6 text-green-600 dark:text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            </div>
                            <h3 class="text-xl font-bold text-green-700 dark:text-green-400">Sin restricción</h3>
                        </div>
                        <ul class="space-y-3 text-gray-700 dark:text-gray-300">
                            <li class="flex items-start gap-2">
                                <svg class="w-5 h-5 text-green-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                <span>Veterinarias reconocidas</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <svg class="w-5 h-5 text-green-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                <span>Petshops</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <svg class="w-5 h-5 text-green-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                <span>Locales pet friendly (cafés, tiendas, etc.)</span>
                            </li>
                            <li class="flex items-start gap-2">
                                <svg class="w-5 h-5 text-green-500 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                <span>Tu auto, moto o bici</span>
                            </li>
                        </ul>
                    </div>

                    {{-- Requires approval --}}
                    <div class="bg-white dark:bg-gray-700 rounded-2xl p-8 shadow-lg border-2 border-amber-200 dark:border-amber-700">
                        <div class="flex items-center gap-3 mb-6">
                            <div class="w-10 h-10 bg-amber-100 dark:bg-amber-900 rounded-full flex items-center justify-center">
                                <svg class="w-6 h-6 text-amber-600 dark:text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 16.5c-.77.833.192 2.5 1.732 2.5z"/></svg>
                            </div>
                            <h3 class="text-xl font-bold text-amber-700 dark:text-amber-400">Consultanos antes</h3>
                        </div>
                        <p class="text-gray-700 dark:text-gray-300 mb-4">
                            Para otros servicios relacionados con mascotas que quieran exhibir la calco,
                            te pedimos que nos consultes primero para asegurarnos de que el lugar cumpla con
                            nuestros estándares de <strong class="text-gray-900 dark:text-white">calidad y trato respetuoso hacia las mascotas</strong>.
                        </p>
                        <a
                            href="{{ $whatsAppLinkConsulta }}"
                            target="_blank"
                            rel="noopener"
                            class="inline-flex items-center gap-2 text-sm font-semibold text-amber-700 dark:text-amber-400 hover:text-amber-800 dark:hover:text-amber-300 transition-colors"
                        >
                            <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                            Consultar por WhatsApp
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- About cost and sustainability --}}
    <div class="py-16 sm:py-24 bg-white dark:bg-gray-900">
        <div class="mx-auto max-w-7xl px-6 lg:px-8">
            <div class="mx-auto max-w-3xl">
                <h2 class="text-3xl font-bold tracking-tight text-gray-900 dark:text-white sm:text-4xl text-center mb-8">
                    Un proyecto que se sostiene con tu ayuda
                </h2>

                <div class="space-y-6 text-lg text-gray-700 dark:text-gray-300 leading-relaxed">
                    <p>
                        Todas las calcos tienen un costo de elaboración, impresión y logística de envío.
                        Los packs tienen un precio accesible que nos permite seguir sosteniendo el proyecto
                        y ampliar la difusión de esta buena causa.
                    </p>
                    <p>
                        Si todavía no tenés tus calcos, podés pedirlas desde nuestra
                        <a href="{{ route('store.calcos.index') }}" class="text-teal-600 dark:text-teal-400 font-semibold hover:underline">página de calcos adhesivas</a>.
                    </p>
                    @if($hasPrintableCalcos)
                        <p>
                            ¿Querés imprimir más cerca tuyo? Pedí acceso a los
                            <a href="{{ route('store.calcos.print') }}" class="text-teal-600 dark:text-teal-400 font-semibold hover:underline">archivos para imprenta</a>
                            con las medidas y el acabado exactos.
                        </p>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Extend reach / collaboration --}}
    <div class="py-16 sm:py-24 bg-gray-50 dark:bg-gray-800">
        <div class="mx-auto max-w-7xl px-6 lg:px-8">
            <div class="mx-auto max-w-3xl text-center">
                <div class="mx-auto w-16 h-16 bg-teal-100 dark:bg-teal-900 rounded-full flex items-center justify-center mb-6">
                    <svg class="w-8 h-8 text-teal-600 dark:text-teal-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>

                <h2 class="text-3xl font-bold tracking-tight text-gray-900 dark:text-white sm:text-4xl mb-6">
                    Querés ayudarnos a llegar más lejos?
                </h2>

                <p class="text-lg text-gray-700 dark:text-gray-300 leading-relaxed mb-4">
                    Siempre estamos felices de conversar con quienes pueden ayudarnos a extender
                    el alcance geográfico de las calcos y especialmente a apoyar a las familias
                    que llevan mucho tiempo buscando a su mascota.
                </p>
                <p class="text-lg text-gray-700 dark:text-gray-300 leading-relaxed mb-8">
                    Si tenés contactos en otras ciudades o provincias, o podés ayudar con la distribución,
                    escribinos y te contamos los beneficios adicionales para colaboradores.
                </p>

                <a
                    href="{{ $whatsAppLinkColaborar }}"
                    target="_blank"
                    rel="noopener"
                    class="inline-flex items-center gap-3 rounded-full bg-green-500 hover:bg-green-600 px-8 py-4 text-lg font-bold text-white shadow-xl hover:shadow-2xl transition-all duration-300 transform hover:-translate-y-1"
                >
                    <svg class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/></svg>
                    Quiero colaborar con la difusión
                </a>
            </div>
        </div>
    </div>

    {{-- Back to calcos page --}}
    <div class="py-12 bg-white dark:bg-gray-900 text-center">
        <a
            href="{{ route('store.calcos.index') }}"
            class="inline-flex items-center gap-2 text-teal-600 dark:text-teal-400 font-semibold hover:underline text-lg"
        >
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Volver a la página de calcos adhesivas
        </a>
    </div>

</div>

@endsection
