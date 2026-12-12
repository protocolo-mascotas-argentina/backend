@extends('layouts.landing')

@section('title', $formConfig['title'])

@push('head')
<script @cspNonce src="{{ NoCaptcha::getJsLink(config('recaptcha.default_language', 'es')) }}" async defer></script>
@endpush

@section('content')

@include('landing.header')

@include('forms.shared._wizard')

@php($isPrefilled = $pet !== null)

<div class="bg-white dark:bg-gray-900 sm:bg-gray-50 sm:px-4 sm:py-12">
<form id="{{ $formConfig['formId'] }}"
      method="post"
      action="{{ route($formConfig['route']) }}"
      enctype="multipart/form-data"
      novalidate
      class="pet-wizard mx-auto w-full max-w-2xl"
      x-data="petFormWizard({
          action: @js(route($formConfig['route'])),
          draftKey: @js($formConfig['formId']),
          submitLabel: 'Emitir el IDM',
          steps: [
              { id: 'mascota', label: @js($isPrefilled ? 'Confirmar datos' : 'Tu mascota') },
              @unless($isPrefilled){ id: 'contacto', label: 'Contacto' },@endunless
              { id: 'senas', label: 'Señas particulares' },
              { id: 'documento', label: 'El documento' },
              { id: 'fotos', label: 'Fotos' },
              { id: 'plan', label: 'Visibilidad' },
          ],
          validators: {
              mascota: [
                  { field: 'pet_name', rule: 'min', length: 3, message: 'Escribí el nombre de tu mascota.' },
                  { field: 'pet_gender', rule: 'required', message: 'Elegí el sexo de tu mascota.' },
                  { field: 'pet_age_estimate', rule: 'required', message: 'Elegí la edad estimada.' },
              ],
              @unless($isPrefilled)
              contacto: [
                  { field: 'contact_name', rule: 'min', length: 3, message: 'Escribí tu nombre completo.' },
                  { field: 'contact_phone', rule: 'required', message: 'Dejanos un teléfono de contacto.' },
                  { field: 'contact_phone_confirmation', rule: 'match', other: 'contact_phone', message: 'Los teléfonos no coinciden.' },
                  { field: 'contact_email', rule: 'required', message: 'Dejanos un email de contacto.' },
                  { field: 'contact_email_confirmation', rule: 'match', other: 'contact_email', message: 'Los emails no coinciden.' },
                  { field: 'location_state', rule: 'required', message: 'Elegí la provincia.' },
                  { field: 'location_city', rule: 'required', message: 'Completá la ciudad.' },
                  { field: 'location_zone', rule: 'required', message: 'Completá el barrio o zona.' },
              ],
              @endunless
              documento: [
                  { field: 'acquisition_type', rule: 'required', message: 'Contanos cómo llegó a tu vida.' },
                  { field: 'day', rule: 'required', message: 'Completá el día.' },
                  { field: 'month', rule: 'required', message: 'Elegí el mes.' },
                  { field: 'year', rule: 'required', message: 'Completá el año.' },
              ],
              fotos: [
                  { rule: 'photos', min: @js((int) config('biz.credential.photos.min')), message: 'Subí al menos {{ (int) config('biz.credential.photos.min') }} fotos para la credencial.' },
              ],
              plan: [
                  { field: 'exposure', rule: 'required', message: 'Elegí cuánto se ve de la ficha.' },
              ],
          },
          review: [
              { label: 'Mascota', step: 'mascota', fields: ['pet_name', 'pet_gender'] },
              { label: 'Nacimiento', step: 'documento', field: 'pet_date_of_birth' },
              { label: 'Cola', step: 'senas', field: 'pet_tail_type' },
              { label: 'Peso y altura', step: 'senas', fields: ['pet_weight_kg', 'pet_height_cm'], separator: ' kg · ' },
              { label: 'Contacto', step: @js($isPrefilled ? 'mascota' : 'contacto'), fields: ['contact_name', 'contact_phone'] },
              { label: 'Microchip', step: 'documento', field: 'microchip_id' },
              { label: 'Fotos', step: 'fotos', kind: 'photos' },
          ],
      })"
      x-on:submit.prevent="submit()"
      x-on:input.debounce.600ms="saveDraft()"
      x-on:change="saveDraft()">
@csrf
<input type="hidden" name="event_id" value="{{ old('event_id', $eventId) }}" />
@if($isPrefilled)
    <input type="hidden" name="pet_id" value="{{ $pet->id }}" />
@endif

<div class="overflow-hidden bg-white dark:bg-gray-800 sm:rounded-2xl sm:shadow-sm sm:ring-1 sm:ring-gray-200 sm:dark:ring-gray-700">

    <div class="flex items-center gap-3 px-4 pt-5 sm:px-8 sm:pt-6">
        <img class="h-10 w-10" src="{{ asset($formConfig['icon']) }}" alt="{{ $formConfig['iconAlt'] }}">
        <div>
            <p class="text-xs font-semibold uppercase tracking-widest text-indigo-600 dark:text-indigo-400">Identificación de Mascota</p>
            <h1 class="text-xl font-bold tracking-tight text-gray-900 dark:text-white sm:text-2xl">{{ $formConfig['headline'] }}</h1>
        </div>
    </div>

    <x-wizard-progress />

    <div class="px-4 py-5 sm:px-8 sm:py-6">

        @include('_validation-errors')

        <div x-show="draftRestored" x-cloak class="dui-alert dui-alert-info mb-6 text-sm">
            <span>Retomamos donde lo dejaste.</span>
            <button type="button" @click="discardDraft()" class="dui-btn dui-btn-ghost dui-btn-xs">Empezar de nuevo</button>
        </div>

        <x-form-context-bar
            :label="$formConfig['contextLabel']"
            note="Servicio gratuito."
            note-class="text-indigo-700 dark:text-indigo-300" />

        <div class="mb-6 rounded-xl border border-indigo-100 bg-indigo-50 p-4 text-sm text-indigo-900 dark:border-indigo-900 dark:bg-indigo-900/20 dark:text-indigo-100">
            El IDM es un documento <strong>extraoficial</strong> emitido por Misión Mascota: no reemplaza ningún
            registro estatal. Es gratuito y vale por un año, renovable sin costo.
        </div>

        {{-- ═══════════ 1. Tu mascota ═══════════ --}}
        <x-wizard-step
            id="mascota"
            :title="$isPrefilled ? 'Confirmá los datos de ' . $pet->name : 'Tu mascota'"
            :subtitle="$isPrefilled
                ? 'Los trajimos de tu publicación. Corregí lo que haga falta: así van a quedar impresos.'
                : 'Los datos que van a figurar en el documento.'">

            @if($isPrefilled)
                <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900 dark:border-emerald-800 dark:bg-emerald-900/20 dark:text-emerald-100">
                    Usamos la ficha de <strong>{{ $pet->name }}</strong> ({{ $pet->reference() }}), con sus fotos y su historia.
                    El IDM queda vinculado a esa misma mascota.
                </div>
            @endif

            <x-input id="pet_name" label="Nombre de {{ $formConfig['petTypeArticle'] }}" name="pet_name" placeholder="Nombre" required />

            @include('forms.partials._breed')

            <x-select-pet-gender :includeUnknown="false"/>

            <x-select id="pet_age_estimate" label="Edad estimada" name="pet_age_estimate" required>
                <option value="" {{ old('pet_age_estimate') == '' ? 'selected' : '' }}></option>
                <option value="P" {{ old('pet_age_estimate') == 'P' ? 'selected' : '' }}>Cachorro (0 a 12 meses)</option>
                <option value="Y" {{ old('pet_age_estimate') == 'Y' ? 'selected' : '' }}>Adulto Joven (1 a 3 años)</option>
                <option value="A" {{ old('pet_age_estimate') == 'A' ? 'selected' : '' }}>Adulto (3 a 6 años)</option>
                <option value="M" {{ old('pet_age_estimate') == 'M' ? 'selected' : '' }}>Adulto Mayor (6 a 9 años)</option>
                <option value="S" {{ old('pet_age_estimate') == 'S' ? 'selected' : '' }}>Senior (más de 9 años)</option>
            </x-select>

            <x-select id="pet_neutered" label="¿Está castrada/esterilizada?" name="pet_neutered">
                <option value="" {{ old('pet_neutered') == '' ? 'selected' : '' }}></option>
                <option value="Y" {{ old('pet_neutered') == 'Y' ? 'selected' : '' }}>Sí</option>
                <option value="N" {{ old('pet_neutered') == 'N' ? 'selected' : '' }}>No</option>
            </x-select>

            <x-color-select label="Color de pelaje" target="pet_coat_color_1" :colors="$coatColors"></x-color-select>
            <x-color-select label="Segundo color (si tiene)" target="pet_coat_color_2" :colors="$coatColors" nullable=true></x-color-select>

            @if($isPrefilled)
                <div class="mt-6 border-t border-gray-100 pt-6 dark:border-gray-700">
                    <h3 class="mb-1 text-sm font-semibold text-gray-900 dark:text-white">Contacto y zona</h3>
                    <p class="mb-4 text-sm text-gray-500 dark:text-gray-400">Los tomamos de tu publicación. Nunca mostramos tu domicilio en la ficha.</p>

                    @include('forms.partials._contact')

                    <x-form-collapse title="Ubicación" hint="Sólo se muestra la ciudad y la provincia.">
                        @include('forms.partials._location')
                    </x-form-collapse>
                </div>
            @endif
        </x-wizard-step>

        {{-- ═══════════ 2. Contacto (sólo formulario en blanco) ═══════════ --}}
        @unless($isPrefilled)
            <x-wizard-step id="contacto" title="¿Cómo te contactamos?" subtitle="Es lo que ve quien encuentre a tu mascota, si vos lo habilitás.">
                @include('forms.partials._contact')

                <div class="mt-6 border-t border-gray-100 pt-6 dark:border-gray-700">
                    <h3 class="mb-1 text-sm font-semibold text-gray-900 dark:text-white">Zona donde vive</h3>
                    <p class="mb-4 text-sm text-gray-500 dark:text-gray-400">En la ficha pública sólo aparecen la ciudad y la provincia; el domicilio nunca se muestra.</p>
                    @include('forms.partials._location')
                </div>
            </x-wizard-step>
        @endunless

        {{-- ═══════════ Señas particulares ═══════════ --}}
        <x-wizard-step
            id="senas"
            title="Señas particulares"
            subtitle="Acá está la diferencia entre un documento que sirve y una foto linda. Tomate el tiempo: tenés a tu mascota al lado.">

            <div class="mb-6 rounded-xl border border-indigo-100 bg-indigo-50 p-4 text-sm text-indigo-900 dark:border-indigo-900 dark:bg-indigo-900/20 dark:text-indigo-100">
                Un aviso de extravío se completa a las apuradas y con lo puesto. Un IDM no: cuanto más exacto sea,
                más sirve el día que alguien tenga que reconocer a tu mascota.
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                <x-input id="pet_weight_kg" label="Peso (kg)" name="pet_weight_kg" type="number" step="0.1" placeholder="Ej: 12.5" help="Aproximado está bien. Ayuda a descartar confusiones con animales parecidos." />
                <x-input id="pet_height_cm" label="Altura a la cruz (cm)" name="pet_height_cm" type="number" placeholder="Ej: 45" help="Del piso al lomo, con la mascota parada." />
            </div>

            <x-select id="pet_coat_length" label="Largo del pelaje" name="pet_coat_length">
                <option value="" {{ old('pet_coat_length') == '' ? 'selected' : '' }}></option>
                <option value="1" {{ old('pet_coat_length') == '1' ? 'selected' : '' }}>Corto</option>
                <option value="2" {{ old('pet_coat_length') == '2' ? 'selected' : '' }}>Medio</option>
                <option value="3" {{ old('pet_coat_length') == '3' ? 'selected' : '' }}>Largo</option>
            </x-select>

            <x-select id="pet_coat_pattern" label="Patrón del pelaje" name="pet_coat_pattern">
                <option value=""></option>
                @foreach($coatPatterns as $pattern)
                    <option value="{{ $pattern->value }}" {{ old('pet_coat_pattern') === $pattern->value ? 'selected' : '' }}>{{ $pattern->label() }}</option>
                @endforeach
            </x-select>

            <x-select id="pet_ear_type" label="Orejas" name="pet_ear_type">
                <option value=""></option>
                @foreach($earTypes as $ear)
                    <option value="{{ $ear->value }}" {{ old('pet_ear_type') === $ear->value ? 'selected' : '' }}>{{ $ear->label() }}</option>
                @endforeach
            </x-select>

            <div class="mt-6 border-t border-gray-100 pt-6 dark:border-gray-700">
                <h3 class="mb-1 text-sm font-semibold text-gray-900 dark:text-white">Cola</h3>
                <p class="mb-4 text-sm text-gray-500 dark:text-gray-400">Describila con precisión: es de las señas que un desconocido puede repetir por teléfono sin equivocarse.</p>

                <x-select id="pet_tail_type" label="¿Cómo es la cola?" name="pet_tail_type">
                    <option value=""></option>
                    @foreach($tailTypes as $tail)
                        <option value="{{ $tail->value }}" {{ old('pet_tail_type') === $tail->value ? 'selected' : '' }}>{{ $tail->label() }}</option>
                    @endforeach
                </x-select>

                <x-input id="pet_tail_notes" label="Detalle de la cola" name="pet_tail_notes" placeholder="Ej: punta blanca, quebrada al medio, pelo largo sólo en la cola" />
            </div>

            <div class="mt-6 border-t border-gray-100 pt-6 dark:border-gray-700"
                 x-data="{ heterochromia: @js((bool) old('pet_eyes_color_2')) }">
                <h3 class="mb-1 text-sm font-semibold text-gray-900 dark:text-white">Ojos</h3>
                <p class="mb-4 text-sm text-gray-500 dark:text-gray-400">Un ojo de otro color es de las señas que más rápido identifican a una mascota.</p>

                <x-color-select label="Color de ojos" target="pet_eyes_color" :colors="$eyesColors" nullable=true></x-color-select>

                {{-- Un solo tap declara la heterocromía y abre el segundo color. --}}
                <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-gray-200 p-4 hover:border-indigo-400 dark:border-gray-700 has-[:checked]:border-indigo-500 has-[:checked]:bg-indigo-50 dark:has-[:checked]:bg-indigo-900/20">
                    <input type="checkbox"
                           class="dui-checkbox mt-1"
                           x-model="heterochromia"
                           @change="if (! heterochromia) { document.getElementById('pet_eyes_color_2').value = '' }">
                    <span class="flex-1">
                        <span class="block font-semibold text-gray-900 dark:text-white">Tiene un ojo de cada color</span>
                        <span class="block text-sm text-gray-500 dark:text-gray-400">Heterocromía: por ejemplo, un ojo zarco y el otro marrón.</span>
                    </span>
                </label>

                <div x-show="heterochromia" x-cloak class="mt-4">
                    <x-color-select label="Color del otro ojo" target="pet_eyes_color_2" :colors="$eyesColors" nullable=true></x-color-select>
                </div>
            </div>

            <div class="mt-6 border-t border-gray-100 pt-6 dark:border-gray-700">
                <h3 class="mb-1 text-sm font-semibold text-gray-900 dark:text-white">Marcas distintivas</h3>
                <p class="mb-4 text-sm text-gray-500 dark:text-gray-400">Manchas, cicatrices, pelo de otro color, una oreja caída, un diente que asoma. Todo lo que la distinga de otra igual.</p>

                <x-textarea id="pet_remarks" name="pet_remarks" label="Describí sus marcas" rows="4"
                            placeholder="Ej: mancha blanca en el pecho con forma de triángulo, cicatriz de 3 cm en la pata trasera izquierda, oreja derecha con una muesca." />
            </div>

            <x-form-collapse title="Collar y chapita" hint="Lo que llevaba puesto habitualmente.">
                @include('forms.partials._accessories', ['requireChoice' => false])
            </x-form-collapse>
        </x-wizard-step>

        {{-- ═══════════ El documento ═══════════ --}}
        <x-wizard-step id="documento" title="El documento" subtitle="Lo que hace de esta ficha una identificación y no una publicación.">
            <x-select id="acquisition_type" label="¿Cómo llegó a tu vida?" name="acquisition_type" required>
                <option value=""></option>
                @foreach($acquisitionTypes as $value => $label)
                    <option value="{{ $value }}" {{ old('acquisition_type') == $value ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </x-select>

            <div class="mt-6">
                <h3 class="mb-1 text-sm font-semibold text-gray-900 dark:text-white">¿Desde cuándo están juntos?</h3>
                <p class="mb-4 text-sm text-gray-500 dark:text-gray-400">Si no recordás el día exacto, poné el que más se acerque.</p>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <x-input id="day" label="Día" name="day" placeholder="Día" type="number" required />
                    <x-select id="month" label="Mes" name="month" required>
                        <option value=""></option>
                        @foreach(['Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre'] as $index => $monthLabel)
                            <option value="{{ $index + 1 }}" {{ old('month') == $index + 1 ? 'selected' : '' }}>{{ $monthLabel }}</option>
                        @endforeach
                    </x-select>
                    <x-input id="year" label="Año" name="year" placeholder="Año" type="number" required />
                </div>
            </div>

            <div class="mt-6 border-t border-gray-100 pt-6 dark:border-gray-700">
                <h3 class="mb-1 text-sm font-semibold text-gray-900 dark:text-white">Fecha de nacimiento</h3>
                <p class="mb-4 text-sm text-gray-500 dark:text-gray-400">Si la sabés exacta, cargala: es el dato que convierte una estimación en una identificación.</p>

                <x-input id="pet_date_of_birth" label="Fecha de nacimiento exacta" name="pet_date_of_birth" type="date"
                         help="Dejala vacía si no la sabés: usamos la edad estimada que cargaste antes." />
            </div>

            <div class="mt-6 border-t border-gray-100 pt-6 dark:border-gray-700">
                <h3 class="mb-1 text-sm font-semibold text-gray-900 dark:text-white">Microchip y tatuaje</h3>
                <p class="mb-4 text-sm text-gray-500 dark:text-gray-400">Si tiene chip o tatuaje, el número queda impreso al dorso de la credencial.</p>
                @include('forms.partials._microchip')

                <x-input id="tattoo_code" label="Tatuaje identificatorio" name="tattoo_code" placeholder="Código del tatuaje, si tiene" />
            </div>

            <x-form-collapse title="Salud registrada" hint="Lo que figura en su libreta sanitaria. Opcional, pero es lo que hace de esta ficha un documento completo.">
                <x-input id="sterilized_at" label="Fecha de castración / esterilización" name="sterilized_at" type="date" />
                <x-input id="sterilized_by" label="Veterinaria que la realizó" name="sterilized_by" placeholder="Nombre de la veterinaria o profesional" />
                <x-input id="health_book_number" label="N° de libreta sanitaria" name="health_book_number" />
                <x-input id="rabies_vaccinated_at" label="Última antirrábica" name="rabies_vaccinated_at" type="date" />
            </x-form-collapse>

            <x-form-collapse title="Historia, salud y carácter" hint="Opcional, pero es lo que convierte el documento en la ficha de tu mascota.">
                <x-textarea id="story" name="story" label="Su historia" placeholder="Cómo llegó, de dónde vino, qué le gusta..." rows="4" />
                <x-textarea id="health_notes" name="health_notes" label="Salud" placeholder="Medicación, alergias, condiciones a tener en cuenta si alguien la encuentra." rows="3" />
                <x-textarea id="personality_notes" name="personality_notes" label="Carácter" placeholder="¿Es miedosa? ¿Se deja agarrar? ¿Responde al nombre?" rows="3" />
                <x-textarea id="additional_notes" name="additional_notes" label="Notas adicionales" rows="2" />
            </x-form-collapse>

            <input type="hidden" name="card_type" value="{{ old('card_type', 'P') }}" />
        </x-wizard-step>

        {{-- ═══════════ Fotos ═══════════ --}}
        <x-wizard-step
            id="fotos"
            title="Las fotos de la credencial"
            subtitle="La primera sale impresa; las demás quedan en la ficha online. Cuantos más ángulos, mejor identifica el documento.">

            @if($isPrefilled)
                <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900 dark:border-emerald-800 dark:bg-emerald-900/20 dark:text-emerald-100">
                    Las fotos de la publicación de {{ $pet->name }} se conservan. Estas se suman: un aviso se saca con lo
                    que hay a mano, un documento se hace con calma.
                </div>
            @endif

            @include('forms.shared._photo-uploader', [
                'photoMin' => $photoMin,
                'photoMax' => $photoMax,
                'photoAngles' => $photoAngles,
                'photoRulesExtra' => [
                    'La primera foto es la que va impresa en la credencial: de frente, con la cara bien visible.',
                    'Indicá el ángulo de cada foto para que la ficha las muestre ordenadas.',
                ],
            ])
        </x-wizard-step>

        {{-- ═══════════ 5. Visibilidad ═══════════ --}}
        <x-wizard-step id="plan" title="Visibilidad" subtitle="Elegí cuánto se ve de la ficha.">

            <fieldset class="space-y-3">
                <legend class="mb-1 text-sm font-semibold text-gray-900 dark:text-white">¿Cuánto se ve de la ficha?</legend>
                <p class="mb-3 text-sm text-gray-500 dark:text-gray-400">Podés cambiarlo cuando quieras, gratis, desde tu panel.</p>

                @foreach($exposures as $exposure)
                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-gray-200 p-4 hover:border-indigo-400 dark:border-gray-700 has-[:checked]:border-indigo-500 has-[:checked]:bg-indigo-50 dark:has-[:checked]:bg-indigo-900/20">
                        <input type="radio" name="exposure" value="{{ $exposure->value }}" class="dui-radio mt-1" {{ old('exposure', 'P') === $exposure->value ? 'checked' : '' }}>
                        <span class="flex-1">
                            <span class="block font-semibold text-gray-900 dark:text-white">{{ $exposure->label() }}</span>
                            <span class="block text-sm text-gray-500 dark:text-gray-400">{{ $exposure->description() }}</span>
                        </span>
                    </label>
                @endforeach
            </fieldset>

            <label class="mt-6 flex cursor-pointer items-start gap-3 rounded-xl border border-gray-200 p-4 dark:border-gray-700">
                <input type="checkbox" name="direct_access" value="1" class="dui-checkbox mt-1" {{ old('direct_access') ? 'checked' : '' }}>
                <span class="flex-1">
                    <span class="block font-semibold text-gray-900 dark:text-white">Permitir el acceso por número de IDM</span>
                    <span class="block text-sm text-gray-500 dark:text-gray-400">
                        Además del QR, la ficha se abre tecleando el número impreso. Cualquiera que pruebe números puede llegar a ella.
                    </span>
                </span>
            </label>

            <dl class="mt-8 divide-y divide-gray-100 rounded-xl border border-gray-200 dark:divide-gray-700 dark:border-gray-700">
                <template x-for="item in summary" :key="item.label">
                    <div class="flex items-center justify-between gap-4 px-4 py-3">
                        <dt class="text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500" x-text="item.label"></dt>
                        <dd class="flex flex-1 items-center justify-end gap-3 text-sm text-gray-900 dark:text-white">
                            <span class="text-right" x-text="item.value || 'Sin completar'"
                                  :class="item.value ? '' : 'text-gray-400 dark:text-gray-500 italic'"></span>
                            <button type="button" @click="go(item.step)" class="dui-btn dui-btn-ghost dui-btn-xs text-indigo-600 dark:text-indigo-400">Editar</button>
                        </dd>
                    </div>
                </template>
            </dl>

            <ul class="mt-6 space-y-1.5 text-sm text-gray-600 dark:text-gray-300">
                <li>✓ Es gratis y vale por un año.</li>
                <li>✓ Incluye ficha con QR y credencial imprimible en PDF.</li>
                <li>✓ Si alguna vez se pierde, el aviso sale con un clic y los datos ya cargados.</li>
                <li>✓ Renovarlo y corregir un dato también es gratis.</li>
            </ul>

            @include('_recaptcha')
        </x-wizard-step>

        <x-wizard-nav submit-label="Emitir el IDM" />
    </div>
</div>
</form>
</div>
@endsection
