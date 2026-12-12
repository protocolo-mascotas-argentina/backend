@extends('layouts.landing')

@section('title', 'Guía de Fotos para Publicaciones - Misión Mascota')

@section('content')

    <div class="min-h-screen bg-gray-50 dark:bg-gray-900 py-12">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">

            {{-- Header --}}
            <div class="text-center mb-12">
                <h1 class="text-4xl font-bold text-gray-900 dark:text-white mb-4">
                    📸 Guía de Fotos para Publicaciones
                </h1>
                <p class="text-xl text-gray-600 dark:text-gray-400">
                    Ayudanos a mantener la calidad de las publicaciones para mejorar las chances de reencuentro
                </p>
            </div>

            {{-- Hard requirements --}}
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-8 mb-8 border-l-4 border-indigo-500">
                <h2 class="text-2xl font-bold text-indigo-600 dark:text-indigo-400 mb-6">
                    📋 Requisitos obligatorios
                </h2>

                <ul class="space-y-4 text-gray-700 dark:text-gray-300">
                    <li class="flex items-start">
                        <span class="inline-block w-6 h-6 text-indigo-500 mr-3 flex-shrink-0">1</span>
                        <div><strong>Mínimo 1 foto y máximo {{ config('biz.form_photos.max') }}</strong> por publicación. Recomendamos subir <strong>al menos 5</strong>: cuantas más fotos haya, mejor podemos analizar el caso y compararlo con otros avisos.</div>
                    </li>
                    <li class="flex items-start">
                        <span class="inline-block w-6 h-6 text-indigo-500 mr-3 flex-shrink-0">2</span>
                        <div><strong>Formato JPG, PNG o WEBP</strong>, hasta {{ config('biz.form_photos.max_size_mb') }}MB cada archivo.</div>
                    </li>
                    <li class="flex items-start">
                        <span class="inline-block w-6 h-6 text-indigo-500 mr-3 flex-shrink-0">3</span>
                        <div><strong>Un solo animal por foto</strong>, sin collages ni varias fotos en un mismo archivo.</div>
                    </li>
                    <li class="flex items-start">
                        <span class="inline-block w-6 h-6 text-indigo-500 mr-3 flex-shrink-0">4</span>
                        <div><strong>Sin texto agregado, marcos ni edición</strong>: la foto tiene que ser la original.</div>
                    </li>
                    <li class="flex items-start">
                        <span class="inline-block w-6 h-6 text-indigo-500 mr-3 flex-shrink-0">5</span>
                        <div><strong>Sin rostros de personas ni datos de contacto</strong> a la vista.</div>
                    </li>
                    <li class="flex items-start">
                        <span class="inline-block w-6 h-6 text-indigo-500 mr-3 flex-shrink-0">6</span>
                        <div><strong>La primera foto es la portada</strong> del aviso: elegí la más clara y reconocible.</div>
                    </li>
                </ul>
            </div>

            {{-- Valid Photos Section --}}
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-8 mb-8">
                <h2 class="text-2xl font-bold text-green-600 dark:text-green-400 mb-6 flex items-center">
                    <svg class="w-8 h-8 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    ✅ Fotos Válidas
                </h2>

                <div class="space-y-4 text-gray-700 dark:text-gray-300">
                    <div class="flex items-start">
                        <span class="inline-block w-6 h-6 text-green-500 mr-3 flex-shrink-0">✓</span>
                        <div>
                            <strong>Claras y enfocadas:</strong> La mascota debe verse nítida y reconocible
                        </div>
                    </div>

                    <div class="flex items-start">
                        <span class="inline-block w-6 h-6 text-green-500 mr-3 flex-shrink-0">✓</span>
                        <div>
                            <strong>Bien iluminadas:</strong> Con luz natural o artificial suficiente para ver detalles
                        </div>
                    </div>

                    <div class="flex items-start">
                        <span class="inline-block w-6 h-6 text-green-500 mr-3 flex-shrink-0">✓</span>
                        <div>
                            <strong>Muestra la mascota completa:</strong> Se ven las características distintivas (color, tamaño, marcas)
                        </div>
                    </div>

                    <div class="flex items-start">
                        <span class="inline-block w-6 h-6 text-green-500 mr-3 flex-shrink-0">✓</span>
                        <div>
                            <strong>Sin información personal visible:</strong> No aparecen DNI, direcciones, teléfonos, patentes de autos, etc.
                        </div>
                    </div>

                    <div class="flex items-start">
                        <span class="inline-block w-6 h-6 text-green-500 mr-3 flex-shrink-0">✓</span>
                        <div>
                            <strong>Formato adecuado:</strong> Fotos en formato JPG, PNG o WEBP
                        </div>
                    </div>

                    <div class="flex items-start">
                        <span class="inline-block w-6 h-6 text-green-500 mr-3 flex-shrink-0">✓</span>
                        <div>
                            <strong>Múltiples ángulos:</strong> Preferentemente de frente, perfil y vista completa
                        </div>
                    </div>
                </div>
            </div>

            {{-- Invalid Photos Section --}}
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-8 mb-8">
                <h2 class="text-2xl font-bold text-red-600 dark:text-red-400 mb-6 flex items-center">
                    <svg class="w-8 h-8 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    ❌ Fotos Inválidas
                </h2>

                <div class="space-y-4 text-gray-700 dark:text-gray-300">
                    <div class="flex items-start">
                        <span class="inline-block w-6 h-6 text-red-500 mr-3 flex-shrink-0">✗</span>
                        <div>
                            <strong>Borrosas o desenfocadas:</strong> No se pueden ver los detalles de la mascota
                        </div>
                    </div>

                    <div class="flex items-start">
                        <span class="inline-block w-6 h-6 text-red-500 mr-3 flex-shrink-0">✗</span>
                        <div>
                            <strong>Muy oscuras:</strong> Fotos con poca luz donde no se distingue bien la mascota
                        </div>
                    </div>

                    <div class="flex items-start">
                        <span class="inline-block w-6 h-6 text-red-500 mr-3 flex-shrink-0">✗</span>
                        <div>
                            <strong>Incompletas:</strong> Solo se ve una parte de la mascota
                        </div>
                    </div>

                    <div class="flex items-start">
                        <span class="inline-block w-6 h-6 text-red-500 mr-3 flex-shrink-0">✗</span>
                        <div>
                            <strong>Violaciones de privacidad:</strong> Contienen información personal visible (DNI, direcciones, teléfonos, patentes)
                        </div>
                    </div>

                    <div class="flex items-start">
                        <span class="inline-block w-6 h-6 text-red-500 mr-3 flex-shrink-0">✗</span>
                        <div>
                            <strong>No es una foto de mascota:</strong> Imágenes de otras cosas, capturas de pantalla, memes
                        </div>
                    </div>

                    <div class="flex items-start">
                        <span class="inline-block w-6 h-6 text-red-500 mr-3 flex-shrink-0">✗</span>
                        <div>
                            <strong>Contenido inapropiado:</strong> Imágenes ofensivas, violentas o que no correspondan
                        </div>
                    </div>
                </div>
            </div>

            {{-- Tips Section --}}
            <div class="bg-white dark:bg-gray-800 rounded-xl shadow-lg p-8 mb-8">
                <h2 class="text-2xl font-bold text-blue-600 dark:text-blue-400 mb-6 flex items-center">
                    <svg class="w-8 h-8 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"></path>
                    </svg>
                    💡 Consejos para Mejores Fotos
                </h2>

                <div class="space-y-4 text-gray-700 dark:text-gray-300">
                    <div class="flex items-start">
                        <span class="inline-block w-6 h-6 text-blue-500 mr-3 flex-shrink-0">•</span>
                        <div>
                            <strong>Limpiá la lente:</strong> Asegurate de que la cámara de tu celular esté limpia
                        </div>
                    </div>

                    <div class="flex items-start">
                        <span class="inline-block w-6 h-6 text-blue-500 mr-3 flex-shrink-0">•</span>
                        <div>
                            <strong>Usá luz natural:</strong> Las fotos tomadas con luz del día son más claras
                        </div>
                    </div>

                    <div class="flex items-start">
                        <span class="inline-block w-6 h-6 text-blue-500 mr-3 flex-shrink-0">•</span>
                        <div>
                            <strong>Enfocá bien:</strong> Tocá la pantalla sobre la mascota para que la cámara enfoque correctamente
                        </div>
                    </div>

                    <div class="flex items-start">
                        <span class="inline-block w-6 h-6 text-blue-500 mr-3 flex-shrink-0">•</span>
                        <div>
                            <strong>Varios ángulos:</strong> Subí fotos desde diferentes perspectivas para que se vean todas las características
                        </div>
                    </div>

                    <div class="flex items-start">
                        <span class="inline-block w-6 h-6 text-blue-500 mr-3 flex-shrink-0">•</span>
                        <div>
                            <strong>Mantené la calma de la mascota:</strong> Fotos tranquilas funcionan mejor que fotos en movimiento
                        </div>
                    </div>

                    <div class="flex items-start">
                        <span class="inline-block w-6 h-6 text-blue-500 mr-3 flex-shrink-0">•</span>
                        <div>
                            <strong>Revisá antes de subir:</strong> Verificá que la foto sea clara y se vea bien antes de publicarla
                        </div>
                    </div>
                </div>
            </div>

            {{-- Contact Support Section --}}
            <div class="bg-gradient-to-r from-green-50 to-emerald-50 dark:from-green-900 dark:to-emerald-900 rounded-xl shadow-lg p-8 mb-8">
                <h2 class="text-2xl font-bold text-gray-900 dark:text-white mb-4 flex items-center">
                    <svg class="w-8 h-8 mr-3 text-green-600 dark:text-green-400" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
                    </svg>
                    ¿Necesitás Ayuda?
                </h2>
                <p class="text-gray-700 dark:text-gray-300 mb-6">
                    Si tenés dudas sobre tus fotos o necesitás ayuda para mejorarlas, nuestro equipo está disponible para asistirte.
                </p>
                <a href="https://wa.me/{{ config('biz.whatsapp_support_phone') }}?text=Hola,%20necesito%20ayuda%20con%20las%20fotos%20de%20mi%20publicación"
                   target="_blank" rel="noopener"
                   class="inline-flex items-center justify-center px-8 py-4 bg-green-600 hover:bg-green-700 text-white font-bold text-lg rounded-lg transition-colors duration-200 shadow-lg hover:shadow-xl">
                    <svg class="w-6 h-6 mr-3" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413z"/>
                    </svg>
                    Contactar por WhatsApp
                </a>
            </div>

            {{-- Back Link --}}
            <div class="text-center">
                <a href="{{ url()->previous() }}" class="inline-flex items-center text-blue-600 dark:text-blue-400 hover:text-blue-700 dark:hover:text-blue-300 font-semibold">
                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                    </svg>
                    Volver
                </a>
            </div>

        </div>
    </div>

@endsection
