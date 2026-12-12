@extends('layouts.landing')

@section('title', $formConfig['title'])

@push('head')
<script @cspNonce src="{{ NoCaptcha::getJsLink(config('recaptcha.default_language', 'es')) }}" async defer></script>
@endpush

@section('content')

@include('landing.header')

@include('forms.shared._wizard')

<div class="bg-white dark:bg-gray-900 sm:bg-gray-50 sm:px-4 sm:py-12">
<form id="{{ $formConfig['formId'] }}"
      method="post"
      action="{{ route($formConfig['route']) }}"
      enctype="multipart/form-data"
      novalidate
      class="pet-wizard mx-auto w-full max-w-2xl"
      x-data="petFormWizard({
          action: @js(route($formConfig['route'])),
          funnel: @js(route('form-funnel.store')),
          draftKey: @js($formConfig['formId']),
          submitLabel: 'Publicar aviso',
          steps: [
              @if($instructionSet){ id: 'instrucciones', label: 'Antes de publicar' },@endif
              { id: 'mascota', label: 'Tu mascota' },
              { id: 'lugar', label: 'Cuándo y dónde' },
              { id: 'contacto', label: 'Contacto' },
              { id: 'fotos', label: 'Fotos' },
              { id: 'revisar', label: 'Revisar' },
          ],
          validators: {
              @if($instructionSet)instrucciones: [
                  { field: 'instructions_accepted', rule: 'checked', message: 'Marcá que leíste y entendés las indicaciones para continuar.' },
              ],@endif
              mascota: [
                  { field: 'pet_name', rule: 'min', length: 3, message: 'Escribí el nombre de tu mascota.' },
                  { field: 'pet_gender', rule: 'required', message: 'Elegí el sexo de tu mascota.' },
                  { field: 'pet_age_estimate', rule: 'required', message: 'Elegí la edad estimada.' },
                  { field: 'collar', rule: 'required', message: 'Contanos si llevaba collar. Si no sabés, elegí «No sé».' },
                  { field: 'collar_color', rule: 'requiredIf', other: 'collar', equals: 'Y', reject: ['null'], anchor: '#swatch-grid-collar_color', message: 'Elegí el color del collar.' },
                  { field: 'collar_description', rule: 'requiredIf', other: 'collar', equals: 'Y', message: 'Describí el collar (material, tachas, hebilla...).' },
                  { field: 'idtag', rule: 'requiredIf', other: 'collar', equals: 'Y', message: 'Contanos si el collar tenía chapita identificatoria.' },
                  { field: 'idtag_description', rule: 'requiredIf', other: 'idtag', equals: 'Y', message: 'Escribí los datos que figuran en la chapita.' },
              ],
              lugar: [
                  { field: 'day', rule: 'required', message: 'Completá el día.' },
                  { field: 'month', rule: 'required', message: 'Elegí el mes.' },
                  { field: 'year', rule: 'required', message: 'Completá el año.' },
                  { field: 'location_state', rule: 'required', message: 'Elegí la provincia.' },
                  { field: 'location_city', rule: 'required', message: 'Completá la ciudad.' },
                  { field: 'location_zone', rule: 'required', message: 'Completá el barrio o zona.' },
                  { field: 'storytelling', rule: 'min', length: @js((int) config('biz.form_story.min')), message: 'Contanos qué pasó, con al menos una frase ({{ (int) config('biz.form_story.min') }} caracteres).' },
              ],
              contacto: [
                  { field: 'contact_name', rule: 'min', length: 3, message: 'Escribí tu nombre completo.' },
                  { field: 'contact_phone', rule: 'required', message: 'Dejanos un teléfono de contacto.' },
                  { field: 'contact_phone_confirmation', rule: 'match', other: 'contact_phone', message: 'Los teléfonos no coinciden.' },
                  { field: 'contact_email', rule: 'required', message: 'Dejanos un email de contacto.' },
                  { field: 'contact_email_confirmation', rule: 'match', other: 'contact_email', message: 'Los emails no coinciden.' },
              ],
              fotos: [
                  { rule: 'photos', min: @js((int) config('biz.form_photos.min')), message: 'Subí al menos {{ (int) config('biz.form_photos.min') }} fotos de tu mascota.' },
              ],
          },
          review: [
              { label: 'Mascota', step: 'mascota', fields: ['pet_name', 'pet_breed_id', 'pet_gender'] },
              { label: 'Edad', step: 'mascota', field: 'pet_age_estimate' },
              { label: 'Fecha', step: 'lugar', fields: ['day', 'month', 'year'], separator: ' / ' },
              { label: 'Zona', step: 'lugar', fields: ['location_zone', 'location_city', 'location_state'] },
              { label: 'Relato', step: 'lugar', field: 'storytelling', truncate: 90 },
              { label: 'Contacto', step: 'contacto', fields: ['contact_name', 'contact_phone', 'contact_email'] },
              { label: 'Fotos', step: 'fotos', kind: 'photos' },
          ],
      })"
      x-on:submit.prevent="submit()"
      x-on:input.debounce.600ms="saveDraft()"
      x-on:change="saveDraft()">
@csrf
<input type="hidden" name="event_id" value="{{ old('event_id', $eventId) }}" />

<div class="overflow-hidden bg-white dark:bg-gray-800 sm:rounded-2xl sm:shadow-sm sm:ring-1 sm:ring-gray-200 sm:dark:ring-gray-700">

    {{-- Wizard header --}}
    <div class="flex items-center gap-3 px-4 pt-5 sm:px-8 sm:pt-6">
        <img class="h-10 w-10" src="{{ asset($formConfig['icon']) }}" alt="{{ $formConfig['iconAlt'] }}">
        <div>
            <p class="text-xs font-semibold uppercase tracking-widest text-rose-600 dark:text-rose-400">Mascota perdida</p>
            <h1 class="text-xl font-bold tracking-tight text-gray-900 dark:text-white sm:text-2xl">{{ $formConfig['headline'] }}</h1>
        </div>
    </div>

    <x-wizard-progress />

    <div class="px-4 py-5 sm:px-8 sm:py-6">

        @include('_validation-errors')

        {{-- Draft notice --}}
        <div x-show="draftRestored" x-cloak class="dui-alert dui-alert-info mb-6 text-sm">
            <span>Retomamos donde lo dejaste.</span>
            <button type="button" @click="discardDraft()" class="dui-btn dui-btn-ghost dui-btn-xs">Empezar de nuevo</button>
        </div>

        <x-form-context-bar :label="$formConfig['contextLabel']" />

        {{-- ═══════════ 0. Antes de empezar ═══════════ --}}
        @if($instructionSet)
            <x-pet-instructions-step :set="$instructionSet" />
        @endif

        {{-- ═══════════ 1. Tu mascota ═══════════ --}}
        <x-wizard-step id="mascota" title="Tu mascota" subtitle="Lo básico para que el buscador empiece a comparar.">
            <x-input id="pet_name" label="Nombre de {{ $formConfig['petTypeArticle'] }} extraviado" name="pet_name" placeholder="Nombre" required />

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

            <x-form-collapse title="Señas particulares" hint="Todo detalle suma para reconocerla en la calle.">
                <x-select id="pet_tail_length" label="Largo de cola / rabo" name="pet_tail_length">
                    <option value="" {{ old('pet_tail_length') == '' ? 'selected' : '' }}></option>
                    <option value="0" {{ old('pet_tail_length') == '0' ? 'selected' : '' }}>Sin cola (cortada)</option>
                    <option value="1" {{ old('pet_tail_length') == '1' ? 'selected' : '' }}>Con cola (natural)</option>
                </x-select>

                <x-color-select label="Color de ojos" target="pet_eyes_color" :colors="$eyesColors" nullable=true></x-color-select>

                <x-textarea id="pet_remarks" name="pet_remarks" label="Marcas distintivas" placeholder="Manchas, cicatrices, comportamiento, alguna herida..." />
            </x-form-collapse>

            {{--
                Deliberately not inside an x-form-collapse: these answers are
                required, and a required field hidden inside a closed block is
                a dead end for anyone who never opens it.
            --}}
            <div class="mt-6 border-t border-gray-100 pt-6 dark:border-gray-700">
                <h3 class="mb-1 text-sm font-semibold text-gray-900 dark:text-white">Collar y chapita</h3>
                <p class="mb-4 text-sm text-gray-500 dark:text-gray-400">Si llevaba algo puesto, es lo que más rápido la relaciona con vos.</p>
                <p class="mb-4 rounded-lg bg-gray-50 px-3 py-2 text-xs text-gray-600 dark:bg-gray-800 dark:text-gray-300">🔒 El color y la descripción del collar y lo que dice la chapita solo los ven vos y moderación: sirven para comprobar quién es la familia real cuando alguien diga que la encontró. Anotá algo que no se vea en las fotos (inscripción, marca, desgaste) y no lo repitas en la descripción pública.</p>

                @include('forms.partials._accessories', ['requireChoice' => true])
            </div>
        </x-wizard-step>

        {{-- ═══════════ 2. Cuándo y dónde ═══════════ --}}
        <x-wizard-step id="lugar" title="¿Cuándo y dónde se perdió?" subtitle="La fecha y la zona son lo que más pesa en las coincidencias.">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <x-input id="day" label="Día" name="day" placeholder="Día" type="number" required />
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
                <x-input id="year" label="Año" name="year" placeholder="Año" default="{{ date('Y') }}" type="number" required />
            </div>

            <div class="mt-6 border-t border-gray-100 pt-6 dark:border-gray-700">
                <h3 class="mb-4 text-sm font-semibold text-gray-900 dark:text-white">Ubicación donde se perdió</h3>
                @include('forms.partials._location')
            </div>

            <x-story-field
                title="Contanos qué pasó"
                label="¿Cómo se perdió?"
                placeholder="Contá con tus palabras lo que pasó: dónde estabas, qué hizo, hacia dónde salió..."
                :prompts="[
                    '¿Se escapó de casa o se perdió en la calle?',
                    '¿De dónde salió? ¿Patio, portón, un paseo, un viaje?',
                    '¿Se asustó con algo? ¿Tormenta, pirotecnia, un ruido?',
                    '¿Hacia dónde salió? ¿Alguien lo vio irse?',
                ]"
                hint="Privado: sólo lo ve el equipo y los grupos de búsqueda. Nos ayuda a orientar la búsqueda."
            />
        </x-wizard-step>

        {{-- ═══════════ 3. Contacto ═══════════ --}}
        <x-wizard-step id="contacto" title="¿Cómo te contactamos?" subtitle="Tus datos no se publican: los usamos para avisarte novedades.">
            <div class="dui-alert dui-alert-success mb-6 text-sm">
                <span>🔒 Tus datos no son públicos. Sólo los ven colaboradores de Misión Mascota para contactarte con novedades.</span>
            </div>

            @include('forms.partials._contact')

            @include('forms.partials._instagram-mention')

            <x-form-collapse title="Detalles reservados" hint="Funciona como contraseña para verificar al verdadero dueño. Nunca se comparte, ni siquiera con quien encuentre a tu mascota.">
                <x-textarea
                    id="reserved_details"
                    name="reserved_details"
                    label="Algo que sólo vos sabrías"
                    placeholder="Una marca debajo del pelaje, una cicatriz oculta, un truco que sólo responde, un apodo especial..."
                    rows="4"
                />
            </x-form-collapse>

            <x-form-collapse title="Más información" hint="Todo esto es opcional y de uso interno del equipo.">
                @include('forms.partials._links')

                @include('forms.partials._prayers-optin')

                @include('forms.partials._exchange-optin')

                <x-textarea id="internal_comments" name="internal_comments" label="Comentarios adicionales" placeholder="¿Algo más que quieras contarnos? Preguntas, sugerencias..." />
            </x-form-collapse>

            @include('forms.partials._search-walks-optin')
        </x-wizard-step>

        {{-- ═══════════ 4. Fotos ═══════════ --}}
        <x-wizard-step id="fotos" title="Último paso: las fotos" subtitle="Ya está todo lo demás. Sumá {{ (int) config('biz.form_photos.min') }} fotos como mínimo (hasta {{ (int) config('biz.form_photos.max') }}) y publicamos.">
            @include('forms.shared._photo-uploader', ['photoRulesExtra' => ['Distintos ángulos: cara, cuerpo entero y marcas distintivas.']])
        </x-wizard-step>

        {{-- ═══════════ 5. Revisar y publicar ═══════════ --}}
        <x-wizard-step id="revisar" title="Revisá y publicá" subtitle="Un último vistazo antes de que empiece la búsqueda.">
            <dl class="divide-y divide-gray-100 rounded-xl border border-gray-200 dark:divide-gray-700 dark:border-gray-700">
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
                <li>✓ Publicar tu aviso no tiene costo.</li>
                <li>✓ Tu publicación será revisada por colaboradores.</li>
                <li>✓ El buscador automático empieza a comparar apenas se publica.</li>
                <li>✓ Podés renovarla gratis mientras esté vigente.</li>
            </ul>

            @include('_recaptcha')
        </x-wizard-step>

        <x-wizard-nav submit-label="Publicar aviso" />
    </div>
</div>
</form>
</div>
@endsection
