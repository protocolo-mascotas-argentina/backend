@extends('layouts.landing')

@section('title', 'Publicar un canino avistado')

@push('head')

<script @cspNonce src="{{ NoCaptcha::getJsLink(config('recaptcha.default_language', 'es')) }}" async defer></script>

<style @cspNonce>
.is-invalid {
    border-color: #dc3545 !important; /* Red border to highlight invalid fields */
}

.invalid-feedback {
    color: #dc3545; /* Red text for error messages */
    font-size: 0.875em;
    margin-top: 0.25rem;
}
</style>
@endpush

@section('content')

@include('landing.header')

<form id="seenDogForm" method="post" action="{{ route('seen-dogs.store') }}" enctype="multipart/form-data">
@csrf
<input type="hidden" name="event_id" value="{{ old('event_id', $eventId) }}" />

<div id="page-bg" class="flex">

    <div class="m-auto w-full sm:w-3/4 md:w-3/4 lg:w-2/4 xl:w-1/4">

        @include('_validation-errors')

        <div>
            <div class="mt-5 mb-10 bg-white rounded-lg shadow">

            @include('_user-auth-reminder')

            <div class="bg-white px-6 py-24 sm:py-8 lg:px-8">
              <div class="mx-auto max-w-2xl text-center">
                <img class="text-base mx-auto w-12 h-12 mb-2" src="{{ asset('/storage/site/icons/perro.png') }}" alt="Publicar Perro Perdido" title="Publicar Perro Perdido">
                <p class="text-base font-semibold leading-7 text-indigo-600">FORMULARIO CA</p>
                <h2 class="mt-2 text-4xl font-bold tracking-tight text-blue-900 sm:text-6xl">Canino Avistado</h2>
                <p class="mt-6 text-lg leading-8 text-gray-600">Si viste un canino y no pudiste retenerlo, publicalo acá para ayudar a su familia en la búsqueda.</p>
                <p class="mt-6 text-sm leading-8 text-indigo-600">Tus datos personales no serán publicados, sólamente estarán a disposición de un colaborador en caso que encontremos rastros de su familia.</p>
              </div>
            </div>


                <div class="flex">
                    <div class="flex-1 py-5 pl-5 overflow-hidden dark:bg-gray-800 dark:text-gray-200 bg-white text-gray-800">
                        <svg class="inline align-text-middle w-8 h-8 mr-2" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                          <path stroke-linecap="round" stroke-linejoin="round" d="M15 9h3.75M15 12h3.75M15 15h3.75M4.5 19.5h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Zm6-10.125a1.875 1.875 0 1 1-3.75 0 1.875 1.875 0 0 1 3.75 0Zm1.294 6.336a6.721 6.721 0 0 1-3.17.789 6.721 6.721 0 0 1-3.168-.789 3.376 3.376 0 0 1 6.338 0Z" />
                        </svg>

                        <h1 class="inline text-2xl font-semibold leading-none">Tus datos de Contacto</h1>

                        <x-info-paragraph>
                            Primero te pedimos tus datos de contacto.
                            En el caso que necesitemos confirmar información de tu mascota, o notificarte de alguna novedad, te contactaremos por estos medios.
                        </x-info-paragraph>
                    </div>
                </div>
                <div class="px-5 pb-4">

                    <x-privacy-level-selector />

                    @include('forms.partials._exchange-optin')

                    <x-input id="contact_name" label="Tu Nombre Completo" name="contact_name" placeholder="Tu Nombre Completo" />

                    <x-input id="contact_phone" label="Teléfono" name="contact_phone" placeholder="Teléfono" />

                    <x-input id="contact_phone_confirmation" label="Confirmar Teléfono" name="contact_phone_confirmation" placeholder="Volvé a escribir tu teléfono" />

                    <x-input id="contact_email" label="Email" name="contact_email" placehemail="Email" />

                    <x-input id="contact_email_confirmation" label="Confirmá tu Email" name="contact_email_confirmation" placehemail="Volvé a escribir tu Email" />

                </div>

                <div class="flex">
                    <div class="flex-1 py-5 pl-5 overflow-hidden dark:bg-gray-800 dark:text-gray-200 bg-white text-gray-800">
                        <svg class="inline align-text-middle w-8 h-8 mr-2" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                          <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 0 0 2.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 0 0-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 0 0 .75-.75 2.25 2.25 0 0 0-.1-.664m-5.8 0A2.251 2.251 0 0 1 13.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25ZM6.75 12h.008v.008H6.75V12Zm0 3h.008v.008H6.75V15Zm0 3h.008v.008H6.75V18Z" />
                        </svg>

                        <h1 class="inline text-2xl font-semibold leading-none">Datos de la mascota avistada</h1>

                        <x-info-paragraph>
                            A continuación completá los datos de la mascota avistada con la mayor precisión posible.
                            Los datos con asterisco rojo son necesarios.
                            Si hay datos que no recordás, podés dejarlos en blanco.
                        </x-info-paragraph>

                    </div>
                </div>
                <div class="px-5 pb-4">

                    <x-info-paragraph>
                        Por favor, ingresá el nombre de la mascota <strong class="text-red-600">sólamente si tiene chapita identificatoria</strong>.
                        <strong class="text-red-600">Si no tiene identificación, no ingreses nada.</strong>
                        Esto ayuda en las búsquedas automáticas.
                    </x-info-paragraph>

                    <x-input id="pet_name" label="Nombre de la mascota (según chapita identificatoria)" name="pet_name" placeholder="Nombre" />

                    @include('forms.partials._breed')

                    <x-select-pet-gender :includeUnknown="true"/>

                    <x-select id="pet_age_estimate" label="Edad Estimada" name="pet_age_estimate">
                        <option value="" {{ old('pet_age_estimate') == '' ? 'selected' : '' }}></option>
                        <option value="P" {{ old('pet_age_estimate') == 'P' ? 'selected' : '' }}>Cachorro (0 a 12 meses)</option>
                        <option value="Y" {{ old('pet_age_estimate') == 'Y' ? 'selected' : '' }}>Adulto Joven (1 a 3 años)</option>
                        <option value="A" {{ old('pet_age_estimate') == 'A' ? 'selected' : '' }}>Adulto (3 a 6 años)</option>
                        <option value="M" {{ old('pet_age_estimate') == 'M' ? 'selected' : '' }}>Adulto Mayor (6 a 9 años)</option>
                        <option value="S" {{ old('pet_age_estimate') == 'S' ? 'selected' : '' }}>Senior (más de 9 años)</option>
                        <option value="U" {{ old('pet_age_estimate') == 'U' ? 'selected' : '' }}>No sé</option>
                    </x-select>

                    <x-select id="pet_size" label="Porte" name="pet_size" required>
                        <option value="" {{ old('pet_size') == '' ? 'selected' : '' }}></option>
                        <option value="1" {{ old('pet_size') == '1' ? 'selected' : '' }}>Mini / Toy</option>
                        <option value="2" {{ old('pet_size') == '2' ? 'selected' : '' }}>Pequeño</option>
                        <option value="3" {{ old('pet_size') == '3' ? 'selected' : '' }}>Mediano</option>
                        <option value="4" {{ old('pet_size') == '4' ? 'selected' : '' }}>Grande</option>
                        <option value="5" {{ old('pet_size') == '5' ? 'selected' : '' }}>Gigante</option>
                    </x-select>
                    <x-help-icon id="pet_size" />
                    <x-help-text id="pet_size" title="Porte">Nos referimos al tamaño aproximado o contextura física del animal.</x-help-text>

                    <x-select id="pet_coat_length" label="Largo del pelaje" name="pet_coat_length" required>
                        <option value="" {{ old('pet_coat_length') == '' ? 'selected' : '' }}></option>
                        <option value="0" {{ old('pet_coat_length') == '0' ? 'selected' : '' }}>Sin pelo</option>
                        <option value="1" {{ old('pet_coat_length') == '1' ? 'selected' : '' }}>Pelo Corto</option>
                        <option value="2" {{ old('pet_coat_length') == '2' ? 'selected' : '' }}>Pelo Medio</option>
                        <option value="3" {{ old('pet_coat_length') == '3' ? 'selected' : '' }}>Pelo Largo</option>
                    </x-select>

                    <x-select id="pet_tail_length" label="Largo de Cola / Rabo" name="pet_tail_length">
                        <option value="" {{ old('pet_tail_length') == '' ? 'selected' : '' }}>No Sé</option>
                        <option value="0" {{ old('pet_tail_length') == '0' ? 'selected' : '' }}>Sin Cola (Cortada)</option>
                        <option value="1" {{ old('pet_tail_length') == '1' ? 'selected' : '' }}>Con Cola (Natural)</option>
                    </x-select>

                    <hr class="my-8">

                    <x-color-select class="mt-6" label="Pelaje Color Principal"  target="pet_coat_color_1" :colors="$coatColors" nullable=true></x-color-select>
                    <x-color-select class="mt-6" label="Pelaje Color Secundario" target="pet_coat_color_2" :colors="$coatColors" nullable=true></x-color-select>
                    <x-color-select class="mt-6" label="Pelaje Color Adicional"  target="pet_coat_color_3" :colors="$coatColors" nullable=true></x-color-select>

                    <hr class="my-8">

                    <x-color-select label="Color de Ojos"  target="pet_eyes_color" :colors="$eyesColors" nullable=true></x-color-select>

                    <x-textarea id="pet_remarks" name="pet_remarks" label="Marcas Distintivas" placeholder="Marcas Distintivas" />
                    <x-help-icon id="pet_remarks"/>
                    <x-help-text id="pet_remarks" title="Consejos para Marcas Distintivas">
                        <ul class="list-inside list-disc">
                            <li>¿Tenía collar cuando lo viste? ¿Color? ¿Chapita?</li>
                            <li>¿Está (castrado/a) / (esterilizado/a)?</li>
                            <li>¿Alguna mancha de color distintiva en su pecho, patas, etc?</li>
                            <li>¿Alguna herida?</li>
                            <li>¿Cómo es su comportamiento? Amigable, Temeroso</li>
                        </ul>
                    </x-help-text>

                </div>

                <div class="px-5 pb-4">
                    <div class="col-span-full">

                        <div class="flex-1 py-5 pl-5 overflow-hidden dark:bg-gray-800 dark:text-gray-200 bg-white text-gray-800">
                            <svg class="inline align-text-middle w-8 h-8 mr-2" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                              <path stroke-linecap="round" stroke-linejoin="round" d="M6.827 6.175A2.31 2.31 0 0 1 5.186 7.23c-.38.054-.757.112-1.134.175C2.999 7.58 2.25 8.507 2.25 9.574V18a2.25 2.25 0 0 0 2.25 2.25h15A2.25 2.25 0 0 0 21.75 18V9.574c0-1.067-.75-1.994-1.802-2.169a47.865 47.865 0 0 0-1.134-.175 2.31 2.31 0 0 1-1.64-1.055l-.822-1.316a2.192 2.192 0 0 0-1.736-1.039 48.774 48.774 0 0 0-5.232 0 2.192 2.192 0 0 0-1.736 1.039l-.821 1.316Z" />
                              <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 12.75a4.5 4.5 0 1 1-9 0 4.5 4.5 0 0 1 9 0ZM18.75 10.5h.008v.008h-.008V10.5Z" />
                            </svg>

                            <h1 class="inline text-2xl font-semibold leading-none">Foto de la mascota</h1>

                            <x-info-paragraph>
                                A continuación te pedimos una foto de buena calidad y lo más completa y descriptiva posible de la mascota.
                                <ul class="list-disc list-inside">
                                <li>Foto SIN ningún texto agregado.</li>
                                <li>Un (1) sólo animal en la foto.</li>
                                <li>Idealmente de cuerpo completo donde salga bien visible la cabeza, el lomo, y las patas.</li>
                                <li>Buena iluminación.</li>
                                <li>SIN rostros de personas.</li>
                                <li>Si tiene accesorios o  abrigos, que sean idealmente los mismos con los que se avistó. En caso contrario aclararlo en las notas.</li>
                                <li>No usar un archivo donde haya más de una foto del mismo animal.</li>
                                <li>Vas a poder subir más fotos una vez realizada la publicación, debés tener usuario registrado.</li>
                                </ul>
                                📌 También, podés enlazar una publicación en redes sociales más abajo.
                            </x-info-paragraph>
                        </div>

                        <label for="cover-photo" class="block text-sm font-medium leading-6 text-gray-900">Foto de Frente</label>
                        <div class="mt-2 flex justify-center rounded-lg border border-dashed border-gray-900/25 px-6 py-10">
                            <div class="text-center">
                                <img class="w-full h-56 mt-2 border border-1 border-gray-500 rounded" id="preview" src="#" alt="Image Preview" style="display:none;">
                                <svg id="previewIcon" class="mx-auto h-12 w-12 text-gray-300" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M1.5 6a2.25 2.25 0 012.25-2.25h16.5A2.25 2.25 0 0122.5 6v12a2.25 2.25 0 01-2.25 2.25H3.75A2.25 2.25 0 011.5 18V6zM3 16.06V18c0 .414.336.75.75.75h16.5A.75.75 0 0021 18v-1.94l-2.69-2.689a1.5 1.5 0 00-2.12 0l-.88.879.97.97a.75.75 0 11-1.06 1.06l-5.16-5.159a1.5 1.5 0 00-2.12 0L3 16.061zm10.125-7.81a1.125 1.125 0 112.25 0 1.125 1.125 0 01-2.25 0z" clip-rule="evenodd" />
                                </svg>
                                <div class="mt-4 flex text-sm leading-6 text-gray-600">
                                    <label for="photo-front" class="relative cursor-pointer rounded-md bg-white font-semibold text-indigo-600 focus-within:outline-none focus-within:ring-2 focus-within:ring-indigo-600 focus-within:ring-offset-2 hover:text-indigo-500">
                                        <span>Selecciona el archivo de foto</span>
                                        <input id="photo-front" name="photo-front" type="file" class="sr-only" accept=".jpg, .jpeg, .png">
                                    <input type="hidden" name="gps_latitude" id="gps_latitude">
                                    <input type="hidden" name="gps_longitude" id="gps_longitude">
                                    </label>
                                    <p class="pl-1"> aquí</p>
                                </div>
                                <p class="text-xs leading-5 text-gray-600">PNG o JPG hasta {{ (int) config('biz.form_photos.max_size_mb') }}MB. Si pesa más de {{ (int) config('biz.form_photos.optimize_over_mb') }}MB la achicamos sola antes de enviarla.</p>

                                <!-- Error message -->
                                @if ($errors->has('photo-front'))
                                    <p class="text-red-500 text-md italic mt-2">
                                        {{ $errors->first('photo-front') }}
                                    </p>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex">
                    <div class="flex-1 py-5 pl-5 overflow-hidden dark:bg-gray-800 dark:text-gray-200 bg-white text-gray-800">
                        <svg class="inline align-text-middle w-8 h-8 mr-2" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                          <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5m-9-6h.008v.008H12v-.008ZM12 15h.008v.008H12V15Zm0 2.25h.008v.008H12v-.008ZM9.75 15h.008v.008H9.75V15Zm0 2.25h.008v.008H9.75v-.008ZM7.5 15h.008v.008H7.5V15Zm0 2.25h.008v.008H7.5v-.008Zm6.75-4.5h.008v.008h-.008v-.008Zm0 2.25h.008v.008h-.008V15Zm0 2.25h.008v.008h-.008v-.008Zm2.25-4.5h.008v.008H16.5v-.008Zm0 2.25h.008v.008H16.5V15Z" />
                        </svg>

                        <h1 class="inline text-2xl font-semibold leading-none">Fecha y Hora</h1>

                        <x-info-paragraph>
                            A continuación completá cuidadosamente los datos de fecha y hora en que viste a esta mascota.
                            Es importante que prestes atención a la fecha teniendo en cuenta día, mes y año, ya que este dato
                            es clave para agilizar las búsquedas en nuestra base de datos.
                        </x-info-paragraph>
                    </div>
                </div>
                <div class="px-5 pb-4">

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">

                    <x-input id="day" label="Día" name="day" placeholder="día" type="number" />

                    <x-select id="month" label="Mes" name="month" required>
                        <option value="" {{ old('month', date('n')) == '' ? 'selected' : '' }}></option>
                        <option value="1" {{ old('month', date('n')) == '1' ? 'selected' : '' }}>Enero</option>
                        <option value="2" {{ old('month', date('n')) == '2' ? 'selected' : '' }}>Febrero</option>
                        <option value="3" {{ old('month', date('n')) == '3' ? 'selected' : '' }}>Marzo</option>
                        <option value="4" {{ old('month', date('n')) == '4' ? 'selected' : '' }}>Abril</option>
                        <option value="5" {{ old('month', date('n')) == '5' ? 'selected' : '' }}>Mayo</option>
                        <option value="6" {{ old('month', date('n')) == '6' ? 'selected' : '' }}>Junio</option>
                        <option value="7" {{ old('month', date('n')) == '7' ? 'selected' : '' }}>Julio</option>
                        <option value="8" {{ old('month', date('n')) == '8' ? 'selected' : '' }}>Agosto</option>
                        <option value="9" {{ old('month', date('n')) == '9' ? 'selected' : '' }}>Septiembre</option>
                        <option value="10" {{ old('month', date('n')) == '10' ? 'selected' : '' }}>Octubre</option>
                        <option value="11" {{ old('month', date('n')) == '11' ? 'selected' : '' }}>Noviembre</option>
                        <option value="12" {{ old('month', date('n')) == '12' ? 'selected' : '' }}>Diciembre</option>
                    </x-select>

                    <x-input id="year" label="Año" name="year" placeholder="Año" default="{{ date('Y') }}" type="number" />

                    </div>

                    <x-input id="time" label="Hora" name="time" placeholder="Hora" />

                </div>

                <div class="flex">
                    <div class="flex-1 py-5 pl-5 overflow-hidden dark:bg-gray-800 dark:text-gray-200 bg-white text-gray-800">
                        <svg class="inline fill-current align-text-top" height="24px" viewBox="0 0 24 24" width="24px" xmlns="http://www.w3.org/2000/svg" fill="#000000">
                            <g>
                                <path d="m4.88889,2.07407l14.22222,0l0,20l-14.22222,0l0,-20z" fill="none" id="svg_1" stroke="null"></path>
                                <path d="m7.07935,0.05664c-3.87,0 -7,3.13 -7,7c0,5.25 7,13 7,13s7,-7.75 7,-13c0,-3.87 -3.13,-7 -7,-7zm-5,7c0,-2.76 2.24,-5 5,-5s5,2.24 5,5c0,2.88 -2.88,7.19 -5,9.88c-2.08,-2.67 -5,-7.03 -5,-9.88z" id="svg_2"></path>
                                <circle cx="7.04807" cy="6.97256" r="2.5" id="svg_3"></circle>
                            </g>
                        </svg>
                        <h1 class="inline text-2xl font-semibold leading-none">Localización</h1>

                        <x-info-paragraph>
                            Ingresá los datos de ubicación del <strong>lugar donde se avistó la mascota en situación de calle</strong>.
                        </x-info-paragraph>
                    </div>
                </div>

                <div class="px-5 pb-4">

                    @include('forms.partials._location')

                </div>

                <div class="flex">
                    <div class="flex-1 py-5 pl-5 overflow-hidden dark:bg-gray-800 dark:text-gray-200 bg-white text-gray-800">
                        <svg class="inline align-text-middle w-8 h-8 mr-2" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                          <path stroke-linecap="round" stroke-linejoin="round" d="M13.19 8.688a4.5 4.5 0 0 1 1.242 7.244l-4.5 4.5a4.5 4.5 0 0 1-6.364-6.364l1.757-1.757m13.35-.622 1.757-1.757a4.5 4.5 0 0 0-6.364-6.364l-4.5 4.5a4.5 4.5 0 0 0 1.242 7.244" />
                        </svg>

                        <h1 class="inline text-2xl font-semibold leading-none">Enlaces</h1>

                        <x-info-paragraph>
                            Si ya publicaste a la mascota en otros sitios y redes sociales, por favor agregá los enlaces a continuación.
                            Usaremos los datos de esos enlaces para completar cualquier dato faltante que pueda ser útil para la búsqueda.
                        </x-info-paragraph>

                    </div>
                </div>

                <div class="px-5 pb-4">

                    <x-input id="link_instagram" label="Instagram" name="link_instagram" placeholder="Instagram" />
                    <x-input id="link_facebook" label="Facebook" name="link_facebook" placeholder="Facebook" />
                    <x-input id="link_other" label="Otra fuente" name="link_other" placeholder="Otra fuente" />

                </div>

                <hr class="mt-4">

                <x-textarea id="internal_comments" name="internal_comments" label="Comentarios Adicionales" placeholder="Comentarios Adicionales" />
                <x-help-icon id="internal_comments"/>
                <x-help-text id="internal_comments" title="Comentarios Adicionales">
                    <p>Acá podés agregar cualquier cosa que consideres necesario.</p>
                    <p>Podés dejarnos preguntas o sugerencias.</p>
                    <p>Lo que escribas acá es de uso interno y privado para el equipo de Misión Mascota, y es para ayudarnos a mejorar la plataforma.</p>
                </x-help-text>

                <hr class="mt-4">

                @include('_user-auth-reminder')

                @include('_recaptcha')

                <div class="p-3">
                    <p class="text-gray-800">Estás por publicar un <span class="text-blue-600 font-bold">perro avistado y no retenido</span>.</p>
                    <p class="text-gray-800">Tu publicación es totalmente GRATUITA.</p>
                    <p class="text-gray-800">Por favor revisá cuidadosamente los datos antes de enviar.</p>
                    <p class="text-gray-800">Tu publicación será revisada por colaboradores y el buscador automático comenzará a buscar coincidencias.</p>
                    <p class="text-indigo-600 pt-3">Siempre estamos mejorando la plataforma. Si tuviste algún inconveniente para publicar, escribinos con tus datos y la descripción del inconveniente para resolverlo.</p>
                    <div id="validationErrors" class="hidden text-red-500"></div>
                </div>
                <div class="p-3">
                    <button id="submitForm" type="submit" class="w-full group relative px-8 py-5 bg-gradient-to-r from-indigo-600 to-blue-600 hover:from-indigo-700 hover:to-blue-700 dark:from-indigo-500 dark:to-blue-500 dark:hover:from-indigo-600 dark:hover:to-blue-600 text-white font-bold text-xl rounded-xl shadow-lg hover:shadow-xl transform hover:scale-[1.02] active:scale-[0.98] transition-all duration-200 flex items-center justify-center gap-3 focus:outline-none focus:ring-4 focus:ring-indigo-300 dark:focus:ring-indigo-800">
                        <svg class="w-8 h-8 transition-transform group-hover:translate-x-1" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 12 3.269 3.125A59.769 59.769 0 0 1 21.485 12 59.768 59.768 0 0 1 3.27 20.875L5.999 12Zm0 0h7.5" />
                        </svg>
                        <span>Publicar Aviso</span>
                    </button>
                </div>
            </div>
{{--
            <div class="mt-5 bg-white shadow cursor-pointer rounded-xl">
                <div class="flex">
                    <div class="flex-1 py-5 pl-5 overflow-hidden dark:bg-gray-800 dark:text-gray-200 bg-white text-gray-800">
                        <ul>
                            <li class="text-xs text-gray-600 uppercase ">Receiver</li>
                            <li>Max Mustermann</li>
                            <li>Musterstrasse 1</li>
                            <li>4020 Linz</li>
                        </ul>
                    </div>
                    <div class="flex-1 py-5 pl-1 overflow-hidden">
                        <ul>
                            <li class="text-xs text-gray-600 uppercase">Sender</li>
                            <li>Rick Astley</li>
                            <li>Rickrolled 11</li>
                            <li>1000 Vienna</li>
                        </ul>
                    </div>
                    <div class="flex-none pt-2.5 pr-2.5 pl-1">
                        <button type="button" class="px-2 py-2 font-medium tracking-wide text-black capitalize transition duration-300 ease-in-out transform rounded-xl hover:bg-gray-300 focus:outline-none active:scale-95">
                            <svg xmlns="http://www.w3.org/2000/svg" height="24px" viewBox="0 0 24 24" width="24px" fill="#000000">
                                <path d="M0 0h24v24H0V0z" fill="none"></path>
                                <path d="M5 18.08V19h.92l9.06-9.06-.92-.92z" opacity=".3"></path>
                                <path d="M20.71 7.04c.39-.39.39-1.02 0-1.41l-2.34-2.34c-.2-.2-.45-.29-.71-.29s-.51.1-.7.29l-1.83 1.83 3.75 3.75 1.83-1.83zM3 17.25V21h3.75L17.81 9.94l-3.75-3.75L3 17.25zM5.92 19H5v-.92l9.06-9.06.92.92L5.92 19z"></path>
                            </svg>
                        </button>
                    </div>
                </div>
            </div>
--}}
        </div>
    </div>
</div>
</form>
@endsection

@push('scripts')
<script @cspNonce>
document.addEventListener('DOMContentLoaded', function() {
    function listenPetNameChanges() {
        const petNameInput = document.getElementById('pet_name');
        let initialValue = petNameInput.value;

        petNameInput.addEventListener('blur', function() {
          if (petNameInput.value !== '' && petNameInput.value !== initialValue) {
            Swal.fire({
              title: 'Importante',
              text: 'Por favor, sólamente ingresá el nombre de la mascota si está identificada con chapita. Su chapita dice: ' + petNameInput.value,
              icon: 'warning',
              confirmButtonText: 'Ok'
            });
            initialValue = petNameInput.value;
          }
        });
    }

    function handleGlobalErrors(error) {
        console.error('Error caught by global handler:', error);
        Swal.fire({
            title: 'Disculpas!',
            text: 'Algo salió mal mientras procesamos tu aviso. No te preocupes, envianos un mensaje por Instagram y nos encargamos de resolverlo a la brevedad.',
            icon: 'warning',
            confirmButtonText: 'Ok'
        });
    }
    window.onerror = function(message, source, lineno, colno, error) {
        handleGlobalErrors(error);
        return true;
    };
    window.onunhandledrejection = function(event) {
        handleGlobalErrors(event.reason);
    };

    function clearValidationErrors() {
        document.querySelectorAll('.invalid-feedback').forEach(el => el.remove());
        document.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
        validationErrors.classList.add('hidden');
        validationErrors.innerHTML = '';
    }

    function disableSubmitButton(disable = true) {
        const submitButton = document.getElementById('submitForm');
        submitButton.disabled = disable;
        submitButton.textContent = disable ? "Publicando..." : "Publicar Aviso";
    }

    document.getElementById('photo-front').addEventListener('change', handleFileChange);

    /*
     * Coordinates are copied out of the photo before it is re-encoded: the
     * shrink drops EXIF, so reading them afterwards would find nothing.
     */
    if (typeof window.preparePhotoField === 'function') {
        window.preparePhotoField(document.getElementById('photo-front'), {
            maxSizeMb: {{ (int) config('biz.form_photos.max_size_mb') }},
            optimizeOverMb: {{ (int) config('biz.form_photos.optimize_over_mb') }},
            latitudeField: 'gps_latitude',
            longitudeField: 'gps_longitude',
        });
    }

    document.getElementById('submitForm').addEventListener('click', handleSubmit);

    listenPetNameChanges();

    function handleFileChange(event) {
        var file = event.target.files[0];
        if (file) {
            var reader = new FileReader();
            reader.onload = function(e) {
                var imgElement = document.getElementById('preview');
                imgElement.src = e.target.result;
                imgElement.style.display = 'block';
                var prevIcon = document.getElementById('previewIcon');
                prevIcon.src = e.target.result;
                prevIcon.style.display = 'none';
            };
            reader.readAsDataURL(file);
        }
    }

    function handleSubmit(e) {
        e.preventDefault();

        Swal.fire({
            title: '¿Confirmar publicación?',
            text: 'Por favor confirmá que los datos sean correctos antes de continuar.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#4f46e5',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Sí, publicar',
            cancelButtonText: 'Revisar datos'
        }).then((result) => {
            if (result.isConfirmed) {
                submitForm();
            }
        });
    }

    async function submitForm() {
        clearValidationErrors();
        disableSubmitButton();

        if (typeof window.photoFieldReady === 'function') {
            await window.photoFieldReady();
        }

        const form = document.getElementById('seenDogForm');
        const formData = new FormData(form);
        const validationErrors = document.getElementById('validationErrors');

        fetch('{{ route('seen-dogs.store') }}', {
            method: 'POST',
            body: formData,
            headers: {
                'Accept': 'application/json', // Expecting JSON response
                'X-Requested-With': 'XMLHttpRequest', // To simulate AJAX call
                'X-CSRF-TOKEN': form.querySelector('input[name="_token"]').value // CSRF token
            },
        })
        .then(handleResponse)
        .catch(handleErrorResponse);

        function handleResponse(response) {
            if (!response.ok) {
                throw response;
            }
            return response.json().then(data => {
                Swal.fire({
                    title: 'Publicado',
                    text: 'Enviamos tu publicación con éxito.',
                    icon: 'success',
                    confirmButtonText: 'Ok'
                }).then(result => {
                    if (result.value && data.redirect) {
                        window.location.href = data.redirect;
                    }
                });
            });
        }

        function handleErrorResponse(errorResponse) {
            disableSubmitButton(false);
            /*
                Publishing needs a verified account. A session that lapsed
                mid-form comes back as 401/403, so send the family where they
                can fix it instead of showing a generic failure.
            */
            if (errorResponse.status === 401 || errorResponse.status === 403) {
                Swal.fire({
                    title: 'Sesión requerida',
                    text: errorResponse.status === 403
                        ? 'Necesitás verificar tu email antes de publicar.'
                        : 'Tu sesión expiró. Volvé a iniciar sesión para publicar.',
                    icon: 'warning',
                    confirmButtonText: 'Continuar',
                }).then(() => {
                    window.location.href = errorResponse.status === 403
                        ? @js(route('verification.notice'))
                        : window.location.pathname;
                });
                return;
            }

            if (errorResponse.status === 422) { // Validation error
                Swal.fire({
                  title: 'Por favor verifica los datos',
                  text: 'Hay datos que necesitan revisión para poder publicar, por favor verificar.',
                  icon: 'warning',
                  confirmButtonText: 'Ok'
                });
                errorResponse.json().then(errors => {
                    displayValidationErrors(errors.errors);
                });
            } else {
                Swal.fire({
                  title: 'Error',
                  text: 'An error occurred. Please try again.',
                  icon: 'error',
                  confirmButtonText: 'Ok'
                });
            }
        }
    }
});

function displayValidationErrors(errors) {
    validationErrors.classList.remove('hidden');
    let errorsHtml = '<ul>';

    Object.keys(errors).forEach(key => {
        const inputField = document.querySelector(`[name="${key}"]`);
        if (inputField) {
            inputField.classList.add('is-invalid');
            const errorMessage = document.createElement('div');
            errorMessage.classList.add('invalid-feedback');
            errorMessage.textContent = errors[key][0];
            if (inputField.nextSibling) {
                inputField.parentNode.insertBefore(errorMessage, inputField.nextSibling);
            } else {
                inputField.parentNode.appendChild(errorMessage);
            }
        }

        errors[key].forEach(error => {
            errorsHtml += `<li>${error}</li>`;
        });
    });

    errorsHtml += '</ul>';
    validationErrors.innerHTML = errorsHtml;
}
</script>
@endpush
