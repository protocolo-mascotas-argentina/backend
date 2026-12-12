@extends('layouts.landing')

@section('title', $formConfig['headline'])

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
              { id: 'mascota', label: 'La mascota' },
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
                  { field: 'pet_gender', rule: 'required', message: 'Elegí el sexo de la mascota.' },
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
                  { field: 'contact_phone', rule: 'either', other: 'contact_email', message: 'Dejanos un teléfono o un email.' },
                  { field: 'contact_phone_confirmation', rule: 'match', other: 'contact_phone', message: 'Los teléfonos no coinciden.' },
                  { field: 'contact_email_confirmation', rule: 'match', other: 'contact_email', message: 'Los emails no coinciden.' },
              ],
              fotos: [
                  { rule: 'photos', min: @js((int) config('biz.form_photos.min')), message: 'Subí al menos {{ (int) config('biz.form_photos.min') }} fotos de la mascota.' },
              ],
          },
          review: [
              { label: 'Mascota', step: 'mascota', fields: ['pet_breed_id', 'pet_gender'] },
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
            <p class="text-xs font-semibold uppercase tracking-widest text-emerald-700 dark:text-emerald-300">Mascota encontrada</p>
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

        {{-- ═══════════ 1. La mascota ═══════════ --}}
        <x-wizard-step id="mascota" title="{{ $formConfig['petDataHeading'] }}" subtitle="Lo que puedas observar. Si no estás seguro de algo, dejalo vacío.">
            <x-select-pet-gender :includeUnknown="false"/>

            <x-select id="pet_age_estimate" label="Edad estimada" name="pet_age_estimate" required>
                <option value="" {{ old('pet_age_estimate') == '' ? 'selected' : '' }}></option>
                <option value="P" {{ old('pet_age_estimate') == 'P' ? 'selected' : '' }}>Cachorro (0 a 12 meses)</option>
                <option value="Y" {{ old('pet_age_estimate') == 'Y' ? 'selected' : '' }}>Adulto Joven (1 a 3 años)</option>
                <option value="A" {{ old('pet_age_estimate') == 'A' ? 'selected' : '' }}>Adulto (3 a 6 años)</option>
                <option value="M" {{ old('pet_age_estimate') == 'M' ? 'selected' : '' }}>Adulto Mayor (6 a 9 años)</option>
                <option value="S" {{ old('pet_age_estimate') == 'S' ? 'selected' : '' }}>Senior (más de 9 años)</option>
            </x-select>

            @include('forms.partials._breed')

            <x-form-collapse title="Señas particulares" hint="Todo detalle suma para que su familia la reconozca.">
                <x-select id="pet_tail_length" label="Largo de cola / rabo" name="pet_tail_length">
                    <option value="" {{ old('pet_tail_length') == '' ? 'selected' : '' }}></option>
                    <option value="1" {{ old('pet_tail_length') == '1' ? 'selected' : '' }}>Con cola (natural)</option>
                    <option value="0" {{ old('pet_tail_length') == '0' ? 'selected' : '' }}>Sin cola (cortada)</option>
                </x-select>

                <x-color-select label="Color de ojos" target="pet_eyes_color" :colors="$eyesColors" nullable=true></x-color-select>

                <x-textarea id="pet_remarks" name="pet_remarks" label="Marcas distintivas" placeholder="Manchas, cicatrices, heridas, comportamiento (amigable, temeroso)..." />

                <x-select id="pet_neutered" label="¿Está castrada/esterilizada?" name="pet_neutered">
                    <option value="" {{ old('pet_neutered') == '' ? 'selected' : '' }}></option>
                    <option value="Y" {{ old('pet_neutered') == 'Y' ? 'selected' : '' }}>Sí</option>
                    <option value="N" {{ old('pet_neutered') == 'N' ? 'selected' : '' }}>No</option>
                    <option value="U" {{ old('pet_neutered') == 'U' ? 'selected' : '' }}>No sé</option>
                </x-select>
            </x-form-collapse>

            {{--
                Deliberately not inside an x-form-collapse: these answers are
                required, and a required field hidden inside a closed block is
                a dead end for anyone who never opens it.
            --}}
            <div class="mt-6 border-t border-gray-100 pt-6 dark:border-gray-700">
                <h3 class="mb-1 text-sm font-semibold text-gray-900 dark:text-white">Collar y chapita</h3>
                <p class="mb-4 text-sm text-gray-500 dark:text-gray-400">Es lo que más rápido relaciona a la mascota con su familia.</p>
                <p class="mb-4 rounded-lg bg-gray-50 px-3 py-2 text-xs text-gray-600 dark:bg-gray-800 dark:text-gray-300">🔒 El color y la descripción del collar y lo que dice la chapita solo los ven vos y moderación: sirven para comprobar quién es la familia real cuando alguien la reclame. Anotá algo que no se vea en las fotos (inscripción, marca, desgaste) y no lo repitas en la descripción pública.</p>

                @include('forms.partials._accessories', ['requireChoice' => true])

                <div id="idtag_pet_name" data-idtag-yes style="display: {{ old('idtag') == \App\Utils\Enums\IdTag::YES->value ? 'block' : 'none' }}">
                    <div class="dui-alert dui-alert-warning my-4 text-sm">
                        <span>Escribí el nombre <strong>sólo si figura en la chapita</strong>. Si no lo dice, dejalo vacío.</span>
                    </div>

                    <x-input id="pet_name" label="Nombre según la chapita" name="pet_name" placeholder="Nombre" />
                </div>
            </div>
        </x-wizard-step>

        {{-- ═══════════ 2. Cuándo y dónde ═══════════ --}}
        <x-wizard-step id="lugar" title="¿Cuándo y dónde la encontraste?" subtitle="Indicá el lugar del hallazgo, no dónde está ahora en tránsito.">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <x-input id="day" label="Día" name="day" placeholder="Día" type="number" step="1" required />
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
                <h3 class="mb-4 text-sm font-semibold text-gray-900 dark:text-white">Lugar del hallazgo</h3>
                @include('forms.partials._location')
            </div>

            <x-story-field
                title="Contanos cómo la encontraste"
                label="Historia del hallazgo"
                placeholder="Contá con tus palabras cómo fue: dónde estaba, cómo la viste, qué hiciste..."
                :prompts="[
                    '¿Dónde estaba exactamente? ¿Calle, plaza, ruta, tu vereda?',
                    '¿Estaba sola? ¿Andaba perdida, asustada, herida?',
                    '¿Llevaba collar, chapita, correa o algo puesto?',
                    '¿Cómo la levantaste? ¿Se acercó sola? ¿Alguien más la vio?',
                ]"
                hint="Privado: sólo lo ve el equipo y los grupos de búsqueda."
            />
        </x-wizard-step>

        {{-- ═══════════ 3. Contacto ═══════════ --}}
        <x-wizard-step id="contacto" title="¿Cómo te contactamos?" subtitle="Para que la familia pueda llegar hasta vos.">
            <div class="dui-alert dui-alert-info mb-6 text-sm">
                <span>Por defecto tus datos son visibles para facilitar el reencuentro, pero podés elegir más privacidad. 🐾</span>
            </div>

            @include('forms.partials._contact')

            @include('forms.partials._instagram-mention')

            @include('forms.partials._exchange-optin')

            <x-form-collapse title="Recompensa">
                @include('forms.partials._reward-preference')

                <p class="text-sm text-gray-500 dark:text-gray-400">
                    Sujeto a <a href="{{ route('rewards.terms') }}" class="underline" target="_blank">Términos y Condiciones del Programa de Recompensa</a>.
                </p>
            </x-form-collapse>

            <x-form-collapse title="Detalles reservados" hint="Si notaste algo que sirva de contraseña para verificar al verdadero dueño, anotalo. Nunca se publica.">
                <x-textarea
                    id="reserved_details"
                    name="reserved_details"
                    label="Detalles secretos observados"
                    placeholder="Una marca debajo del pelaje, una cicatriz oculta, responde a algún comando, una mancha no visible en las fotos..."
                    rows="4"
                />
            </x-form-collapse>

            <x-form-collapse title="Más información" hint="Todo esto es opcional y de uso interno del equipo.">
                @include('forms.partials._links')

                <x-textarea id="internal_comments" name="internal_comments" label="Comentarios adicionales" placeholder="¿Algo más que quieras contarnos? Preguntas, sugerencias..." />
            </x-form-collapse>

            @include('forms.partials._search-walks-optin')
        </x-wizard-step>

        {{-- ═══════════ 4. Fotos ═══════════ --}}
        <x-wizard-step id="fotos" title="Último paso: las fotos" subtitle="Ya está todo lo demás. Sumá {{ (int) config('biz.form_photos.min') }} fotos como mínimo (hasta {{ (int) config('biz.form_photos.max') }}) y publicamos.">
            @include('forms.shared._photo-uploader', ['photoRulesExtra' => ['Distintos ángulos: cara y cuerpo entero.', 'Si lleva accesorios, que sean los mismos con los que la encontraste.']])
        </x-wizard-step>

        {{-- ═══════════ 5. Revisar y publicar ═══════════ --}}
        <x-wizard-step id="revisar" title="Revisá y publicá" subtitle="Un último vistazo antes de buscar a su familia.">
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
                <li>✓ Tu publicación es totalmente gratuita.</li>
                <li>✓ Será revisada por colaboradores.</li>
                <li>✓ El buscador automático empieza a comparar apenas se publica.</li>
            </ul>

            @include('_recaptcha')
        </x-wizard-step>

        <x-wizard-nav submit-label="Publicar aviso" />
    </div>
</div>
</form>
</div>
@endsection

@push('scripts')
<script @cspNonce>
document.addEventListener('DOMContentLoaded', function () {
    const petNameInput = document.getElementById('pet_name');
    if (!petNameInput) { return; }

    let lastWarned = petNameInput.value;

    petNameInput.addEventListener('blur', function () {
        if (petNameInput.value === '' || petNameInput.value === lastWarned) { return; }
        lastWarned = petNameInput.value;
        window.Swal.fire({
            title: 'Importante',
            text: 'Ingresá el nombre sólo si la mascota tiene chapita identificatoria. Su chapita dice: ' + petNameInput.value,
            icon: 'warning',
            confirmButtonText: 'Ok',
        });
    });
});
</script>
@endpush
