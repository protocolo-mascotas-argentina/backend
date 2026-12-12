@extends('layouts.landing')

@section('title', $isLost ? 'Publicar mascota perdida' : 'Publicar mascota encontrada')

@section('content')

@include('landing.header')

<div class="bg-gray-50 px-4 py-8 dark:bg-gray-900 sm:py-12">
<form method="post"
      action="{{ route('quick-post.'.$kind->value.'.store', ['species' => $species]) }}"
      novalidate
      class="mx-auto flex w-full max-w-xl flex-col gap-8"
      x-data="quickPostForm()"
      @submit.prevent="submit($event)"
      @input="clearField($event.target)"
      @change="clearField($event.target)">
    @csrf
    <input type="hidden" name="event_id" value="{{ $draft->event_id }}" />

    <header class="flex flex-col gap-2">
        <h1 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white sm:text-3xl">
            @if($isLost)
                Publicá a tu {{ $isDog ? 'perro perdido' : 'gato perdido' }}
            @else
                Publicá el {{ $isDog ? 'perro' : 'gato' }} que encontraste
            @endif
        </h1>
        <p class="text-sm text-gray-500 dark:text-gray-400">
            Fotos, lugar y lo que pasó. En un minuto está publicado; después te ayudamos a completarlo.
        </p>
    </header>

    @if(session('resumed'))
        <div class="rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-800 dark:border-green-800 dark:bg-green-900/20 dark:text-green-300">
            ¡Tu cuenta está lista! Revisá los datos y tocá <strong>Publicar</strong>.
        </div>
    @endif

    @if($errors->any())
        <div id="quick-post-errors" role="alert" data-server-error x-data x-init="$el.scrollIntoView({ block: 'center' })"
             class="flex flex-col gap-2 rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800 dark:border-red-800 dark:bg-red-900/20 dark:text-red-300">
            <p class="font-bold">Tu aviso todavía no se publicó. Revisá esto y tocá Publicar otra vez:</p>
            <ul class="flex list-disc flex-col gap-1 pl-5 font-medium">
                @foreach($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if(($values['duplicate_dismissed'] ?? null) === 'Y')
        <input type="hidden" name="duplicate_dismissed" value="Y" />
    @endif

    @if($duplicateUrl)
        <div role="alert" x-data x-init="$el.scrollIntoView({ block: 'center' })"
             class="flex flex-col gap-3 rounded-2xl border-2 border-amber-300 bg-amber-50 p-5 dark:border-amber-700 dark:bg-amber-900/20">
            <p class="text-base font-bold text-gray-900 dark:text-white">¿Ya publicaste a {{ $values['pet_name'] ?? 'tu mascota' }}?</p>
            <p class="text-sm text-gray-700 dark:text-gray-300">Hay un aviso con el mismo nombre, del mismo día. Si es el tuyo, no hace falta publicarlo otra vez.</p>
            <div class="flex flex-wrap gap-2">
                <a href="{{ $duplicateUrl }}" class="rounded-full bg-amber-600 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-700">Ver ese aviso</a>
                <button type="submit" name="duplicate_dismissed" value="Y"
                        class="rounded-full border-2 border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-800 hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100 dark:hover:bg-gray-700">
                    No, es otra mascota: publicar
                </button>
            </div>
        </div>
    @endif

    <section data-field="uploaded_photos" class="flex flex-col gap-4 rounded-2xl bg-white p-5 shadow-sm dark:bg-gray-800 sm:p-6">
        @include('forms.shared._photo-uploader', [
            'eventId' => $draft->event_id,
            'photoMin' => 1,
            'photoUploadBase' => '/publicar/fotos/',
            'stagedPhotos' => $stagedPhotos,
        ])
        @error('uploaded_photos')
            <p data-server-error class="text-sm font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
        @enderror
    </section>

    <section class="flex flex-col gap-6 rounded-2xl bg-white p-5 shadow-sm dark:bg-gray-800 sm:p-6">
        @if($isLost)
            <div data-field="pet_name">
                <x-input id="pet_name" label="¿Cómo se llama?" name="pet_name" placeholder="Nombre" :default="$values['pet_name'] ?? ''" required />
            </div>
        @endif

        <x-quick-post.choice name="pet_gender"
                             label="¿Es macho o hembra?"
                             :options="$isLost ? ['M' => 'Macho', 'F' => 'Hembra'] : ['M' => 'Macho', 'F' => 'Hembra', 'U' => 'No sé']"
                             :selected="$values['pet_gender'] ?? null" />

        <fieldset data-field="day month year" class="flex flex-col gap-2"
                  x-data="{
                      today: @js(now()->toDateString()),
                      yesterday: @js(now()->subDay()->toDateString()),
                      date: @js($initialDate),
                      mode: null,
                      init() {
                          this.mode = this.date === null ? null : (this.date === this.today ? 'today' : (this.date === this.yesterday ? 'yesterday' : 'other'));
                      },
                      pick(mode) {
                          this.mode = mode;
                          if (mode === 'today') { this.date = this.today; }
                          if (mode === 'yesterday') { this.date = this.yesterday; }
                          if (mode === 'other' && (this.date === this.today || this.date === this.yesterday)) { this.date = null; }
                      },
                      part(index) { return this.date ? String(parseInt(this.date.split('-')[index], 10)) : ''; },
                      local(value) { const [y, m, d] = value.split('-').map(Number); return new Date(y, m - 1, d); },
                      get valid() { return /^\d{4}-\d{2}-\d{2}$/.test(this.date || '') && this.date <= this.today; },
                      get longLabel() {
                          if (! this.valid) { return ''; }
                          const text = new Intl.DateTimeFormat('es-AR', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }).format(this.local(this.date));
                          return text.charAt(0).toUpperCase() + text.slice(1);
                      },
                      get relativeLabel() {
                          if (! this.valid) { return ''; }
                          const days = Math.round((this.local(this.today) - this.local(this.date)) / 86400000);
                          const relative = new Intl.RelativeTimeFormat('es-AR', { numeric: 'auto' });
                          if (days < 14) { return relative.format(-days, 'day'); }
                          if (days < 60) { return relative.format(-Math.floor(days / 7), 'week'); }
                          if (days < 365) { return relative.format(-Math.floor(days / 30), 'month'); }
                          return relative.format(-Math.floor(days / 365), 'year');
                      },
                  }">
            <legend class="mb-2 text-sm font-semibold text-gray-900 dark:text-gray-100">
                {{ $isLost ? '¿Cuándo se perdió?' : '¿Cuándo lo encontraste?' }}
            </legend>
            <div class="flex flex-wrap gap-2">
                @foreach(['today' => 'Hoy', 'yesterday' => 'Ayer', 'other' => 'Otro día'] as $mode => $modeLabel)
                    <button type="button"
                            @click="pick('{{ $mode }}')"
                            :class="mode === '{{ $mode }}' ? 'border-indigo-600 bg-indigo-600 text-white dark:border-indigo-500 dark:bg-indigo-500' : 'border-gray-300 bg-white text-gray-700 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200'"
                            class="inline-flex min-w-[5.5rem] items-center justify-center rounded-full border-2 px-4 py-2.5 text-sm font-semibold transition focus:outline-none focus-visible:ring-4 focus-visible:ring-indigo-200 dark:focus-visible:ring-indigo-900">
                        {{ $modeLabel }}
                    </button>
                @endforeach
            </div>
            <input type="date"
                   x-show="mode === 'other'"
                   x-cloak
                   x-model="date"
                   :max="today"
                   min="2014-01-01"
                   aria-label="Fecha"
                   class="mt-2 w-full rounded-lg border-2 border-gray-300 bg-white px-4 py-3 text-base text-gray-900 focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-100 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:focus:border-indigo-400 dark:focus:ring-indigo-900" />
            <p x-show="valid" x-cloak aria-live="polite" data-date-preview
               class="mt-1 flex flex-wrap items-baseline gap-x-2 rounded-lg bg-indigo-50 px-4 py-3 text-base dark:bg-indigo-950/40">
                <span class="font-semibold text-indigo-900 dark:text-indigo-100" x-text="longLabel"></span>
                <span class="text-sm text-indigo-700 dark:text-indigo-300" x-text="'(' + relativeLabel + ')'"></span>
            </p>
            <input type="hidden" name="day" :value="part(2)" />
            <input type="hidden" name="month" :value="part(1)" />
            <input type="hidden" name="year" :value="part(0)" />
            @error('day')
                <p data-server-error class="text-sm font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
            @enderror
        </fieldset>
    </section>

    @if($mapsKey)
        @include('_google-maps-script', ['apiKey' => $mapsKey])
    @endif

    <section data-field="location_lat location_lng" class="flex flex-col gap-1 rounded-2xl bg-white p-5 shadow-sm dark:bg-gray-800 sm:p-6"
             x-data="quickLocation({ hasMaps: @js(filled($mapsKey)), provinces: @js($provinces), lat: @js($pin['lat']), lng: @js($pin['lng']), withStreet: @js($withStreet) })">
        <h2 class="mb-4 text-sm font-semibold text-gray-900 dark:text-gray-100">{{ $isLost ? '¿Dónde se perdió?' : '¿Dónde lo encontraste?' }}</h2>

        <div x-show="mapsReady" x-cloak class="mb-6 flex flex-col gap-3">
            <input type="text" x-ref="search" autocomplete="off"
                   placeholder="Buscá la calle, el barrio o la ciudad"
                   aria-label="Buscar el lugar"
                   class="w-full rounded-lg border-2 border-gray-300 bg-white px-4 py-3.5 text-base text-gray-900 placeholder-gray-400 focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-100 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:placeholder-gray-500 dark:focus:border-indigo-400 dark:focus:ring-indigo-900"
                   @keydown.enter.prevent />
            <button type="button" @click="locate()" :disabled="locating"
                    class="inline-flex items-center gap-2 self-start rounded-full border-2 border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-800 transition hover:border-indigo-500 disabled:opacity-60 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-100">
                <span aria-hidden="true">📍</span>
                <span x-text="locating ? 'Buscando dónde estás…' : 'Usar mi ubicación actual'"></span>
            </button>
            <p x-show="locateError" x-text="locateError" class="text-sm text-amber-700 dark:text-amber-400"></p>
            <div x-show="lat !== null" class="flex flex-col gap-2">
                <div x-ref="map" class="h-56 w-full overflow-hidden rounded-xl border border-gray-200 dark:border-gray-700"></div>
                <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-gray-500 dark:text-gray-400">
                    <span>Mové el pin si hace falta. El punto exacto no se publica.</span>
                    <button type="button" @click="clearPin()" class="font-semibold text-gray-600 underline dark:text-gray-300">Quitar el pin</button>
                </div>
            </div>
        </div>

        <input type="hidden" name="location_lat" :value="lat ?? ''" />
        <input type="hidden" name="location_lng" :value="lng ?? ''" />

        <div data-field="location_state">
            <x-state-select id="location_state" label="Provincia" name="location_state" required :selected="$values['location_state'] ?? null" />
        </div>
        <div data-field="location_city">
            <x-input id="location_city" label="Ciudad o localidad" name="location_city" placeholder="Ciudad" :default="$values['location_city'] ?? ''" required />
        </div>
        <div data-field="location_zone">
            <x-input id="location_zone" label="Barrio (opcional)" name="location_zone" placeholder="Barrio o zona" :default="$values['location_zone'] ?? ''" />
        </div>

        <button type="button" x-show="!withStreet" @click="withStreet = true"
                class="self-start text-sm font-semibold text-indigo-600 hover:text-indigo-800 dark:text-indigo-400 dark:hover:text-indigo-300">
            + Agregar calle y altura
        </button>
        <div x-show="withStreet" x-cloak class="flex flex-col gap-1">
            <p class="mb-4 text-xs text-gray-500 dark:text-gray-400">La dirección exacta no se publica: sólo ayuda a comparar con casos cercanos.</p>
            <div data-field="location_street">
                <x-input id="location_street" label="Calle" name="location_street" placeholder="Calle" :default="$values['location_street'] ?? ''" />
            </div>
            <div data-field="location_number location_postal_code location_extra">
                <x-input id="location_number" label="Altura" name="location_number" type="number" placeholder="Altura" :default="$values['location_number'] ?? ''" />
            </div>
        </div>
        @error('location_lat')
            <p data-server-error class="text-sm font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
        @enderror
    </section>

    <section class="flex flex-col gap-6 rounded-2xl bg-white p-5 shadow-sm dark:bg-gray-800 sm:p-6"
             x-data="{ collar: @js(old('collar', $values['collar'] ?? null)), story: @js(old('storytelling', $values['storytelling'] ?? '')) }">
        <div data-field="storytelling" class="flex flex-col gap-2">
            <label for="storytelling" class="text-sm font-semibold text-gray-900 dark:text-gray-100">
                Contanos qué pasó <span class="ml-1 text-lg font-bold text-red-600 dark:text-red-400">*</span>
            </label>
            <p class="text-xs text-gray-500 dark:text-gray-400">
                {{ $isLost ? 'Cómo se perdió, cómo es, si tiene alguna marca. Todo lo que puedas contar será de ayuda para el seguimiento del caso y su búsqueda.' : 'Dónde y cómo lo encontraste, cómo está, si tiene alguna marca. Todo lo que puedas contar será de ayuda para el seguimiento del caso y su búsqueda.' }}
            </p>
            <textarea id="storytelling" name="storytelling" rows="6" x-model="story"
                      class="w-full rounded-lg border-2 px-4 py-3 text-base text-gray-900 placeholder-gray-400 focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-100 dark:bg-gray-700 dark:text-white dark:placeholder-gray-500 dark:focus:border-indigo-400 dark:focus:ring-indigo-900 {{ $errors->has('storytelling') ? 'border-red-500 dark:border-red-400' : 'border-gray-300 dark:border-gray-600' }}"></textarea>
            <p class="text-xs"
               :class="story.trim().length >= {{ (int) config('biz.form_story.min') }} ? 'text-green-700 dark:text-green-400' : 'text-gray-400 dark:text-gray-500'"
               x-text="story.trim().length >= {{ (int) config('biz.form_story.min') }} ? '✓ Listo' : 'Al menos una frase (' + story.trim().length + ' de {{ (int) config('biz.form_story.min') }})'"></p>
            @error('storytelling')
                <p data-server-error class="text-sm font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
            @enderror
        </div>

        <x-quick-post.choice name="collar" label="¿Tenía collar?" model="collar"
                             :options="['Y' => 'Sí', 'N' => 'No', 'U' => 'No sé']"
                             :selected="$values['collar'] ?? null" />

        <div x-show="collar === 'Y'" x-cloak>
            <x-quick-post.choice name="idtag" label="¿Tenía chapita con datos?"
                                 :options="['Y' => 'Sí', 'N' => 'No', 'U' => 'No sé']"
                                 :selected="$values['idtag'] ?? null" />
        </div>
    </section>

    <section class="flex flex-col gap-1 rounded-2xl bg-white p-5 shadow-sm dark:bg-gray-800 sm:p-6"
             x-data="{ known: @js($knownPhone), phone: @js(old('contact_phone', $values['contact_phone'] ?? $knownPhone ?? '')), get readBack() { return formatArgentinePhone(this.phone); } }">
        <h2 class="mb-1 text-sm font-semibold text-gray-900 dark:text-gray-100">Tu teléfono</h2>
        <p class="mb-4 text-xs text-gray-500 dark:text-gray-400">
            Para que te avisen si {{ $isLost ? 'alguien lo ve' : 'aparece su familia' }}. No se muestra a cualquiera: sólo a quienes coinciden con tu caso.
        </p>

        <div data-field="contact_phone" class="flex flex-col gap-2">
            <label for="contact_phone" class="text-sm font-semibold text-gray-900 dark:text-gray-100">
                <span x-text="known && phone.trim() === known ? '¿Sigue siendo este?' : 'Celular con código de área'"></span>
                <span class="ml-1 text-lg font-bold text-red-600 dark:text-red-400">*</span>
            </label>
            <input id="contact_phone" name="contact_phone" type="tel" inputmode="tel" autocomplete="tel" x-model="phone" placeholder="11 2345 6789"
                   class="w-full rounded-lg border-2 bg-white px-4 py-3.5 text-base text-gray-900 placeholder-gray-400 focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-100 dark:bg-gray-700 dark:text-white dark:placeholder-gray-500 dark:focus:border-indigo-400 dark:focus:ring-indigo-900 {{ $errors->has('contact_phone') ? 'border-red-500 dark:border-red-400' : 'border-gray-300 dark:border-gray-600' }}" />
            <p x-show="phone.trim() !== '' && readBack" x-cloak aria-live="polite" data-phone-read-back
               class="rounded-lg bg-indigo-50 px-4 py-3 text-base text-indigo-900 dark:bg-indigo-950/40 dark:text-indigo-100">
                Te van a contactar al <strong class="whitespace-nowrap" x-text="readBack"></strong>. Revisá que esté bien.
            </p>
            <p x-show="phone.replace(/\D/g, '').length >= 6 && ! readBack" x-cloak aria-live="polite"
               class="rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:bg-amber-900/20 dark:text-amber-200">
                Revisá el número: va con el código de área, 10 números en total (por ejemplo 11 2345 6789).
            </p>
            @error('contact_phone')
                <p data-server-error class="text-sm font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
            @enderror
        </div>
    </section>

    <section class="flex flex-col gap-1 rounded-2xl bg-white p-5 shadow-sm dark:bg-gray-800 sm:p-6"
             x-data="{ handle: @js(old('contact_instagram', $values['contact_instagram'] ?? $knownInstagram ?? '')) }">
        <h2 class="mb-1 text-sm font-semibold text-gray-900 dark:text-gray-100">Tu Instagram <span class="font-normal text-gray-500 dark:text-gray-400">(opcional)</span></h2>
        <p class="mb-4 text-xs text-gray-500 dark:text-gray-400">
            Si difundimos tu caso en el Instagram de Misión Mascota, podemos mencionar tu cuenta para que te escriban.
        </p>

        <div data-field="contact_instagram" class="flex flex-col gap-2">
            <label for="contact_instagram" class="text-sm font-semibold text-gray-900 dark:text-gray-100">Usuario</label>
            <div class="flex items-center rounded-lg border-2 bg-white focus-within:border-indigo-500 focus-within:ring-4 focus-within:ring-indigo-100 dark:bg-gray-700 dark:focus-within:border-indigo-400 dark:focus-within:ring-indigo-900 {{ $errors->has('contact_instagram') ? 'border-red-500 dark:border-red-400' : 'border-gray-300 dark:border-gray-600' }}">
                <span class="pl-4 text-base text-gray-400">@</span>
                <input id="contact_instagram" name="contact_instagram" type="text" autocomplete="off" autocapitalize="none" spellcheck="false" x-model="handle" placeholder="tu.usuario"
                       class="w-full border-0 bg-transparent px-2 py-3.5 text-base text-gray-900 placeholder-gray-400 focus:outline-none focus:ring-0 dark:text-white dark:placeholder-gray-500" />
            </div>
            @error('contact_instagram')
                <p data-server-error class="text-sm font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
            @enderror
        </div>

        <label data-field="instagram_mention" x-show="handle.trim() !== ''" x-cloak class="mt-3 flex cursor-pointer items-start gap-3 text-sm text-gray-700 dark:text-gray-300">
            <input type="hidden" name="instagram_mention" value="0">
            <input type="checkbox" name="instagram_mention" value="1" class="mt-0.5 h-5 w-5 rounded border-gray-300 text-indigo-600 focus:ring-indigo-500"
                   @checked(old('instagram_mention', ($values['instagram_mention'] ?? 'N') === 'Y'))>
            <span>Sí, pueden mencionar mi cuenta cuando publiquen el caso en su Instagram.</span>
        </label>
    </section>

    @if($isGuest)
        <section class="flex flex-col gap-4 rounded-2xl bg-white p-5 shadow-sm dark:bg-gray-800 sm:p-6">
            <div>
                <h2 class="text-sm font-semibold text-gray-900 dark:text-gray-100">Tu cuenta</h2>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                    Con tu e-mail seguís el caso y te avisamos de las coincidencias. Si ya tenés cuenta, poné tu e-mail y tu contraseña.
                </p>
            </div>

            <button type="submit" name="account" value="google" :disabled="submitting"
                    class="inline-flex w-full items-center justify-center gap-3 rounded-xl border-2 border-gray-300 bg-white px-4 py-3 text-base font-semibold text-gray-800 transition hover:bg-gray-50 disabled:opacity-60 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-100 dark:hover:bg-gray-600">
                <svg class="h-5 w-5" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                    <path d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z" fill="#4285F4"/>
                    <path d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z" fill="#34A853"/>
                    <path d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.07H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.93l2.85-2.22.81-.62z" fill="#FBBC05"/>
                    <path d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.07l3.66 2.84c.87-2.6 3.3-4.53 6.16-4.53z" fill="#EA4335"/>
                </svg>
                Publicar con Google
            </button>

            <p class="text-center text-xs font-semibold uppercase tracking-wide text-gray-400 dark:text-gray-500">o con tu e-mail</p>

            <div data-field="account_email" class="flex flex-col gap-2">
                <label for="account_email" class="text-sm font-semibold text-gray-900 dark:text-gray-100">E-mail</label>
                <input id="account_email" name="account_email" type="email" autocomplete="email" value="{{ old('account_email') }}"
                       class="w-full rounded-lg border-2 border-gray-300 bg-white px-4 py-3.5 text-base text-gray-900 placeholder-gray-400 focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-100 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:placeholder-gray-500 dark:focus:border-indigo-400 dark:focus:ring-indigo-900" />
                @error('account_email')
                    <p data-server-error class="text-sm font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>
            <div data-field="account_password" class="flex flex-col gap-2">
                <label for="account_password" class="text-sm font-semibold text-gray-900 dark:text-gray-100">Contraseña <span class="font-normal text-gray-500 dark:text-gray-400">(si es tu primera vez, elegí una de 8 o más)</span></label>
                <input id="account_password" name="account_password" type="password" autocomplete="current-password"
                       class="w-full rounded-lg border-2 border-gray-300 bg-white px-4 py-3.5 text-base text-gray-900 placeholder-gray-400 focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-100 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:placeholder-gray-500 dark:focus:border-indigo-400 dark:focus:ring-indigo-900" />
                <a href="{{ route('password.request') }}" target="_blank" class="self-start text-xs font-semibold text-indigo-600 underline dark:text-indigo-400">¿Olvidaste tu contraseña?</a>
                @error('account_password')
                    <p data-server-error class="text-sm font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>
            <div data-field="account_name" class="flex flex-col gap-2">
                <label for="account_name" class="text-sm font-semibold text-gray-900 dark:text-gray-100">Tu nombre <span class="font-normal text-gray-500 dark:text-gray-400">(sólo si es tu primera vez)</span></label>
                <input id="account_name" name="account_name" type="text" autocomplete="name" value="{{ old('account_name') }}"
                       class="w-full rounded-lg border-2 border-gray-300 bg-white px-4 py-3.5 text-base text-gray-900 placeholder-gray-400 focus:border-indigo-500 focus:outline-none focus:ring-4 focus:ring-indigo-100 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:placeholder-gray-500 dark:focus:border-indigo-400 dark:focus:ring-indigo-900" />
                @error('account_name')
                    <p data-server-error class="text-sm font-medium text-red-600 dark:text-red-400">{{ $message }}</p>
                @enderror
            </div>

            @if($recaptcha)
                <div data-field="g-recaptcha-response" class="flex flex-col gap-1">
                    <p class="text-xs text-gray-500 dark:text-gray-400">Sólo si es tu primera vez:</p>
                    <div class="max-w-full overflow-x-auto">
                        <script @cspNonce src="{{ NoCaptcha::getJsLink(config('recaptcha.default_language', 'es')) }}" async defer></script>
                        {!! NoCaptcha::display() !!}
                    </div>
                </div>
            @endif

            <x-auth.terms-notice />
        </section>
    @endif

    <div class="flex flex-col gap-3">
        <div data-field="general" role="alert" class="flex flex-col gap-1"></div>
        <button type="submit"
                :disabled="submitting"
                class="w-full rounded-xl px-6 py-4 text-lg font-bold text-white shadow-sm transition focus:outline-none focus-visible:ring-4 disabled:opacity-60 {{ $isLost ? 'bg-red-600 hover:bg-red-700 focus-visible:ring-red-200 dark:focus-visible:ring-red-900' : 'bg-green-600 hover:bg-green-700 focus-visible:ring-green-200 dark:focus-visible:ring-green-900' }}">
            <span x-show="!submitting">Publicar</span>
            <span x-show="submitting" x-cloak>Publicando…</span>
        </button>
        <a href="{{ $wizardUrl }}" class="text-center text-sm text-gray-500 underline hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200">
            Prefiero el formulario completo
        </a>
    </div>
</form>
</div>

@endsection

@pushonce('scripts')
<script @cspNonce>
/*
    Sends the quick form without leaving the page, so a missed answer is
    pointed out where it is (next to the field, scrolled into view) instead
    of reloading at the top. Whatever needs a new page (sign up, the help
    card, the success page) comes back as a redirect to follow.
*/
function quickPostForm() {
    const failures = {
        419: 'La página estuvo abierta mucho tiempo. Recargala y volvé a tocar Publicar.',
        429: 'Probaste muchas veces seguidas. Esperá un minuto y volvé a tocar Publicar.',
    };

    return {
        submitting: false,

        async submit(event) {
            const form = event.target;

            if (this.submitting) { return; }

            this.clearAll(form);

            if (window.photoUploaderBusy && window.photoUploaderBusy()) {
                this.show(form, { uploaded_photos: ['Esperá a que terminen de subir las fotos.'] });
                return;
            }

            const data = new FormData(form);
            if (event.submitter && event.submitter.name) { data.append(event.submitter.name, event.submitter.value); }

            this.submitting = true;

            let response;
            try {
                response = await fetch(form.action, {
                    method: 'POST',
                    body: data,
                    credentials: 'same-origin',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
            } catch (error) {
                this.fail(form, { general: ['No pudimos enviar el aviso. Revisá tu conexión y volvé a tocar Publicar.'] });
                return;
            }

            const body = await response.json().catch(() => ({}));

            if (response.ok && body.redirect) {
                window.location.assign(body.redirect);
                return;
            }

            if (response.status === 422 && body.errors) {
                this.fail(form, body.errors);
                return;
            }

            this.fail(form, { general: [failures[response.status] || 'Algo falló de nuestro lado. Probá de nuevo en un momento.'] });
        },

        fail(form, errors) {
            this.submitting = false;
            if (window.grecaptcha && form.querySelector('.g-recaptcha')) { window.grecaptcha.reset(); }
            this.show(form, errors);
        },

        /** Each message next to its field; anything without one above the button. */
        show(form, errors) {
            for (const [key, messages] of Object.entries(errors)) {
                const field = key.split('.')[0];
                const box = form.querySelector('[data-field~="' + field + '"]') || form.querySelector('[data-field~="general"]');
                const message = document.createElement('p');
                message.dataset.liveError = '';
                message.className = 'text-sm font-medium text-red-600 dark:text-red-400';
                message.textContent = [].concat(messages)[0];
                box.appendChild(message);
            }

            const first = form.querySelector('[data-live-error]');
            if (!first) { return; }
            first.scrollIntoView({ block: 'center', behavior: 'smooth' });
            const control = first.closest('[data-field]').querySelector('input:not([type=hidden]), select, textarea');
            if (control) { control.focus({ preventScroll: true }); }
        },

        clearAll(form) {
            form.querySelectorAll('[data-live-error], [data-server-error]').forEach((element) => element.remove());
        },

        clearField(target) {
            const box = target.closest('[data-field]');
            if (box) { box.querySelectorAll('[data-live-error]').forEach((element) => element.remove()); }
        },
    };
}

/*
    An Argentine number read back the way people say it (11 2345-6789,
    351 555-1234), without the country code, the mobile 9, the 0 or the 15
    people type. Null when it does not come to 10 digits, so the form can
    ask to check it.
*/
function formatArgentinePhone(raw) {
    let digits = String(raw || '').replace(/\D/g, '');
    if (digits.startsWith('54')) { digits = digits.slice(2); }
    if (digits.startsWith('9') && digits.length === 11) { digits = digits.slice(1); }
    if (digits.startsWith('0')) { digits = digits.slice(1); }
    if (digits.length === 12 && digits.slice(2, 4) === '15' && digits.startsWith('11')) { digits = digits.slice(0, 2) + digits.slice(4); }
    if (digits.length === 12 && digits.slice(3, 5) === '15') { digits = digits.slice(0, 3) + digits.slice(5); }
    if (digits.length !== 10) { return null; }
    if (digits.startsWith('11')) { return '11 ' + digits.slice(2, 6) + '-' + digits.slice(6); }

    return digits.slice(0, 3) + ' ' + digits.slice(3, 6) + '-' + digits.slice(6);
}

/*
    The quick form's place picker: Places search, "usar mi ubicación" and a
    draggable pin, all filling the plain fields below. Those fields are the
    form; when Maps does not load (no key, blocked, offline) they are all
    there is, and the pin is never required.
*/
function quickLocation({ hasMaps, provinces, lat, lng, withStreet }) {
    return {
        mapsReady: false,
        locating: false,
        locateError: '',
        lat: lat === null ? null : Number(lat),
        lng: lng === null ? null : Number(lng),
        withStreet,
        map: null,
        marker: null,

        init() {
            if (hasMaps) { this.waitForMaps(0); }
        },

        waitForMaps(tries) {
            if (window.google && window.google.maps && window.google.maps.places) {
                this.mapsReady = true;
                this.$nextTick(() => this.setUp());
                return;
            }
            if (tries < 50) { setTimeout(() => this.waitForMaps(tries + 1), 200); }
        },

        setUp() {
            const search = new google.maps.places.Autocomplete(this.$refs.search, {
                componentRestrictions: { country: 'ar' },
                fields: ['address_components', 'geometry'],
            });
            search.addListener('place_changed', () => {
                const place = search.getPlace();
                if (!place.geometry) { return; }
                this.fill(place.address_components || []);
                this.drop(place.geometry.location.lat(), place.geometry.location.lng());
            });
            if (this.lat !== null) { this.drop(this.lat, this.lng); }
        },

        locate() {
            this.locateError = '';
            if (!('geolocation' in navigator)) {
                this.locateError = 'Tu navegador no comparte la ubicación. Buscá el lugar o completalo abajo.';
                return;
            }
            this.locating = true;
            navigator.geolocation.getCurrentPosition((position) => {
                this.locating = false;
                this.drop(position.coords.latitude, position.coords.longitude);
                new google.maps.Geocoder().geocode({ location: { lat: this.lat, lng: this.lng } }, (results, status) => {
                    if (status === 'OK' && results[0]) { this.fill(results[0].address_components); }
                });
            }, () => {
                this.locating = false;
                this.locateError = 'No pudimos saber dónde estás. Buscá el lugar o completalo abajo.';
            }, { enableHighAccuracy: true, timeout: 10000 });
        },

        drop(lat, lng) {
            this.lat = Math.round(lat * 1e7) / 1e7;
            this.lng = Math.round(lng * 1e7) / 1e7;
            const position = { lat: this.lat, lng: this.lng };

            this.$nextTick(() => {
                if (this.map === null) {
                    this.map = new google.maps.Map(this.$refs.map, {
                        center: position,
                        zoom: 16,
                        disableDefaultUI: true,
                        zoomControl: true,
                        gestureHandling: 'cooperative',
                    });
                    this.marker = new google.maps.Marker({ position, map: this.map, draggable: true });
                    this.marker.addListener('dragend', (event) => {
                        this.lat = Math.round(event.latLng.lat() * 1e7) / 1e7;
                        this.lng = Math.round(event.latLng.lng() * 1e7) / 1e7;
                    });
                    return;
                }
                this.map.panTo(position);
                this.marker.setPosition(position);
            });
        },

        clearPin() {
            this.lat = null;
            this.lng = null;
        },

        fill(components) {
            const part = (type) => {
                const found = components.find((component) => component.types.includes(type));
                return found ? found.long_name : '';
            };

            const province = this.province(part('administrative_area_level_1'));
            const city = part('locality') || part('administrative_area_level_2');
            const zone = part('sublocality_level_1') || part('sublocality') || part('neighborhood');
            const street = part('route');
            const number = (part('street_number').match(/\d+/) || [''])[0];

            this.set('location_state', province);
            this.set('location_city', city);
            this.set('location_zone', zone);
            if (street) {
                this.withStreet = true;
                this.set('location_street', street);
                this.set('location_number', number);
            }
        },

        /** Google's province name, matched to the site's list. */
        province(name) {
            const plain = (text) => text.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase().trim();
            let wanted = plain(name).replace(/^provincia de /, '');
            if (/ciudad autonoma|capital federal|^caba$/.test(wanted)) { wanted = 'ciudad autonoma de buenos aires'; }
            if (wanted.startsWith('tierra del fuego')) { wanted = 'tierra del fuego'; }

            return provinces.find((candidate) => plain(candidate) === wanted) || '';
        },

        set(id, value) {
            const field = document.getElementById(id);
            if (!field || !value) { return; }
            field.value = value;
            field.dispatchEvent(new Event('change', { bubbles: true }));
        },
    };
}
</script>
@endpushonce
