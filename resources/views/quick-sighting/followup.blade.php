@extends('layouts.landing')

@section('title', 'Buscando a su familia - Misión Mascota')

@push('head')
    <meta name="robots" content="noindex">
@endpush

@section('content')

@include('landing.header')

<div class="bg-gray-50 px-4 py-6 dark:bg-gray-900 sm:py-10"
     x-data="sightingFollowup(@js([
         'statusUrl' => route('quick-sighting.followup.status', ['token' => $formSubmission->event_id]),
         'pageUrl' => route('submissions.complete', ['token' => $formSubmission->event_id]),
         'initial' => $initialStatus,
         'csrf' => csrf_token(),
         'offersToHold' => $offersToHold,
     ]))"
     x-init="start()">
    <div class="mx-auto flex w-full max-w-xl flex-col gap-5">

        <section class="flex flex-col gap-6 rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-800 sm:p-6" aria-live="polite">
            <header class="flex flex-col gap-2">
                <p class="text-xs font-semibold uppercase tracking-wider text-gray-500 dark:text-gray-400">Avistaje recibido · Gracias</p>
                <h1 class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white" x-text="headline()">Buscando a su familia…</h1>
                <p class="text-sm leading-relaxed text-gray-600 dark:text-gray-300" x-text="subline()">Comparamos tu foto con las mascotas perdidas de la zona. Suele tardar uno o dos minutos: dejá esta página abierta.</p>
            </header>

            <ol class="flex flex-col" x-show="showsSteps()">
                <template x-for="(step, index) in steps()" :key="step.key">
                    <li class="relative flex gap-3 pb-5 last:pb-0">
                        <span x-show="index < steps().length - 1" class="absolute left-3 top-7 h-[calc(100%-1.75rem)] w-px bg-gray-200 dark:bg-gray-700" aria-hidden="true"></span>
                        <span class="relative flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-xs font-semibold"
                              :class="{
                                  'bg-gray-900 text-white dark:bg-white dark:text-gray-900': step.state === 'done',
                                  'bg-white text-orange-600 ring-2 ring-orange-500 dark:bg-gray-800 dark:text-orange-400': step.state === 'current',
                                  'bg-white text-gray-400 ring-1 ring-gray-300 dark:bg-gray-800 dark:text-gray-500 dark:ring-gray-600': step.state === 'todo',
                              }">
                            <svg x-show="step.state === 'done'" class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" /></svg>
                            <span x-show="step.state === 'current'" class="h-2 w-2 animate-pulse rounded-full bg-orange-500"></span>
                            <span x-show="step.state === 'todo'" x-text="step.number"></span>
                        </span>
                        <span class="flex flex-col pt-0.5">
                            <span class="text-sm font-semibold"
                                  :class="step.state === 'todo' ? 'text-gray-400 dark:text-gray-500' : 'text-gray-900 dark:text-white'"
                                  x-text="step.label"></span>
                            <span class="text-sm text-gray-500 dark:text-gray-400" x-show="step.hint" x-text="step.hint"></span>
                        </span>
                    </li>
                </template>
            </ol>

            <div x-show="phase === 'needs_account'" x-cloak class="flex flex-col gap-4 text-sm leading-relaxed text-gray-700 dark:text-gray-300">
                <p>Ingresá o creá tu cuenta gratis y empezamos a comparar tu foto con las mascotas perdidas de la zona. Cuando vuelvas, los parecidos van a estar acá.</p>
                <div class="flex flex-wrap items-center gap-4">
                    <a href="{{ route('quick-sighting.claim', ['token' => $formSubmission->event_id]) }}" class="dui-btn dui-btn-primary">Ingresar y buscar a su familia</a>
                    <button type="button" @click="decline()" class="text-sm font-medium text-gray-500 underline-offset-4 hover:underline dark:text-gray-400">Prefiero no</button>
                </div>
            </div>

            <p x-show="phase === 'waiting_review'" x-cloak class="rounded-xl bg-gray-50 p-4 text-sm leading-relaxed text-gray-700 dark:bg-gray-900 dark:text-gray-300">
                El equipo lo revisa a mano y lo cruza con las mascotas perdidas. La próxima vez, ingresá antes de reportar y te mostramos los parecidos en el momento.
            </p>

            <p x-show="phase === 'delayed'" x-cloak class="rounded-xl bg-gray-50 p-4 text-sm leading-relaxed text-gray-700 dark:bg-gray-900 dark:text-gray-300">
                Ya avisamos al equipo. No hace falta que esperes acá: cuando esté listo te llega una notificación a la campanita.
            </p>

            <p x-show="phase === 'done' && canAnswer" x-cloak class="rounded-xl bg-gray-50 p-4 text-sm leading-relaxed text-gray-700 dark:bg-gray-900 dark:text-gray-300">
                Seguimos comparando tu avistaje con cada mascota perdida nueva. Si aparece una muy parecida, te avisamos por la campanita y por email.
            </p>

            <a x-show="phase === 'linked_case' && caseUrl" x-cloak :href="caseUrl" class="dui-btn dui-btn-primary self-start">Ver el caso</a>

            <button type="button" x-show="stalled" x-cloak @click="resume()" class="dui-btn dui-btn-ghost dui-btn-sm self-start">Buscar novedades</button>
        </section>

        <section x-show="matches.length > 0" x-cloak class="flex flex-col gap-3">
            <div class="flex flex-col gap-1 px-1 pt-2">
                <h2 class="text-lg font-bold text-gray-900 dark:text-white"
                    x-text="totalCount === 1 ? 'Una mascota perdida se parece' : totalCount + ' mascotas perdidas se parecen'"></h2>
                <p class="text-sm text-gray-600 dark:text-gray-300" x-text="canAnswer
                    ? '¿Alguna es la que viste? Compará las fotos con calma y contanos: si es, le avisamos ya a su familia.'
                    : '¿Alguna es la que viste? Abrí la que más se parezca y compará las fotos con calma.'"></p>
            </div>

            <ul class="flex flex-col gap-3">
                <template x-for="match in visibleMatches()" :key="match.id">
                    <li class="overflow-hidden rounded-2xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800">
                        <a :href="match.url" class="group flex gap-4 p-3 focus:outline-none focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-orange-500">
                            <template x-if="match.picture || match.thumbnail">
                                <img :src="match.picture || match.thumbnail" :alt="'Foto de ' + match.pet_name" loading="lazy"
                                     class="h-24 w-24 shrink-0 rounded-xl bg-gray-100 object-cover dark:bg-gray-700 sm:h-28 sm:w-28">
                            </template>
                            <template x-if="!match.picture && !match.thumbnail">
                                <span class="flex h-24 w-24 shrink-0 items-center justify-center rounded-xl bg-gray-100 text-xs text-gray-400 dark:bg-gray-700 sm:h-28 sm:w-28">Sin foto</span>
                            </template>
                            <span class="flex min-w-0 flex-1 flex-col gap-1">
                                <span class="flex flex-wrap items-center gap-2">
                                    <span class="truncate text-base font-semibold text-gray-900 dark:text-white" x-text="match.pet_name"></span>
                                    <span class="rounded-full px-2 py-0.5 text-xs font-medium"
                                          :class="match.close ? 'bg-orange-50 text-orange-700 ring-1 ring-inset ring-orange-200 dark:bg-orange-950 dark:text-orange-300 dark:ring-orange-900' : 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300'"
                                          x-text="match.close ? 'Muy parecido' : 'Parecido lejano'"></span>
                                </span>
                                <span class="text-sm text-gray-500 dark:text-gray-400" x-show="match.lost_at" x-text="'Se perdió el ' + match.lost_at"></span>
                                <span class="text-sm text-gray-500 dark:text-gray-400" x-show="match.location">
                                    <span x-text="match.location"></span><span x-show="match.distance" x-text="' · a ' + match.distance + ' km'"></span>
                                </span>
                                <span x-show="match.reward_offered" class="text-sm font-medium text-gray-700 dark:text-gray-200">Su familia ofrece recompensa</span>
                                <span class="mt-auto text-sm font-medium text-gray-900 underline-offset-4 group-hover:underline dark:text-white">Ver y comparar →</span>
                            </span>
                        </a>

                        <div x-show="canAnswer" class="border-t border-gray-100 px-3 py-3 dark:border-gray-700">
                            <div x-show="match.answer === 'yes'" class="flex items-start gap-3 text-sm">
                                <svg class="mt-0.5 h-5 w-5 shrink-0 text-green-600 dark:text-green-500" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 1 0 0-16 8 8 0 0 0 0 16Zm3.857-9.809a.75.75 0 0 0-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 1 0-1.06 1.061l2.5 2.5a.75.75 0 0 0 1.137-.089l4-5.5Z" clip-rule="evenodd" /></svg>
                                <div class="flex flex-col gap-1">
                                    <p class="font-semibold text-gray-900 dark:text-white" x-text="'Le avisamos a la familia de ' + match.pet_name + '.'"></p>
                                    <p class="text-gray-600 dark:text-gray-300" x-text="match.shared_contact ? 'Va a poder ver tu contacto para llamarte.' : 'Te pueden escribir por mensajes desde Misión Mascota.'"></p>
                                    <button type="button" class="self-start text-xs font-medium text-gray-500 underline-offset-4 hover:underline dark:text-gray-400" @click="answer(match, 'no')">Me confundí, no es</button>
                                </div>
                            </div>

                            <div x-show="match.answer !== 'yes' && form.id !== match.id" class="flex flex-wrap items-center gap-2">
                                <span x-show="match.answer === 'no'" class="mr-1 text-xs font-medium text-gray-500 dark:text-gray-400">Descartado</span>
                                <button type="button" class="dui-btn dui-btn-primary dui-btn-sm" @click="openForm(match)">¡Es este!</button>
                                <button type="button" x-show="match.answer !== 'no'" class="dui-btn dui-btn-ghost dui-btn-sm text-gray-600 dark:text-gray-300" @click="answer(match, 'no')" :disabled="sending">No es</button>
                            </div>

                            <form x-show="form.id === match.id" x-cloak @submit.prevent="answer(match, 'yes')" class="flex flex-col gap-4 text-sm text-gray-800 dark:text-gray-200">
                                <fieldset class="flex flex-col gap-2">
                                    <legend class="mb-2 font-semibold text-gray-900 dark:text-white">¿Sigue donde la viste?</legend>
                                    <div class="flex flex-wrap gap-4">
                                        <label class="flex items-center gap-2"><input type="radio" value="yes" x-model="form.still_there" class="dui-radio dui-radio-primary dui-radio-sm"> Sí</label>
                                        <label class="flex items-center gap-2"><input type="radio" value="no" x-model="form.still_there" class="dui-radio dui-radio-primary dui-radio-sm"> No</label>
                                        <label class="flex items-center gap-2"><input type="radio" value="unknown" x-model="form.still_there" class="dui-radio dui-radio-primary dui-radio-sm"> No sé</label>
                                    </div>
                                </fieldset>
                                <label x-show="form.still_there === 'yes'" class="flex items-start gap-2">
                                    <input type="checkbox" x-model="form.can_hold" class="dui-checkbox dui-checkbox-primary dui-checkbox-sm mt-0.5">
                                    <span>Puedo retenerla hasta que llegue su familia</span>
                                </label>
                                <label class="flex items-start gap-2">
                                    <input type="checkbox" x-model="form.shares_contact" class="dui-checkbox dui-checkbox-primary dui-checkbox-sm mt-0.5">
                                    <span>Compartir mi contacto con su familia para que me llame</span>
                                </label>
                                <label x-show="form.shares_contact && needsPhone" class="flex flex-col gap-1">
                                    <span class="font-medium text-gray-900 dark:text-white">Tu teléfono, con código de área</span>
                                    <input type="tel" inputmode="tel" autocomplete="tel" x-model="form.phone" class="dui-input dui-input-bordered dui-input-sm w-full max-w-xs" placeholder="11 5555 1234">
                                </label>
                                <p x-show="formError" x-text="formError" class="text-sm text-red-600 dark:text-red-400"></p>
                                <div class="flex flex-wrap items-center gap-4">
                                    <button type="submit" class="dui-btn dui-btn-primary dui-btn-sm" :disabled="sending">Avisar a su familia</button>
                                    <button type="button" class="text-sm font-medium text-gray-500 underline-offset-4 hover:underline dark:text-gray-400" @click="closeForm()">Cancelar</button>
                                </div>
                            </form>
                        </div>
                    </li>
                </template>
            </ul>

            <div class="flex flex-wrap items-center justify-between gap-3 px-1">
                <button type="button" x-show="discardedCount() > 0" @click="showDiscarded = !showDiscarded" class="text-sm font-medium text-gray-500 underline-offset-4 hover:underline dark:text-gray-400"
                        x-text="showDiscarded ? 'Ocultar descartados' : 'Ver descartados (' + discardedCount() + ')'"></button>
                <button type="button" x-show="hiddenCount() > 0" @click="showAll()" :disabled="loadingAll"
                        class="dui-btn dui-btn-ghost dui-btn-sm" x-text="loadingAll ? 'Cargando…' : 'Ver ' + hiddenCount() + ' más'"></button>
            </div>
        </section>

        <section class="flex gap-4 rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-800">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-orange-50 text-orange-600 dark:bg-orange-950 dark:text-orange-400" aria-hidden="true">
                <svg class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor"><path d="m9.653 16.915-.005-.003-.019-.01a20.759 20.759 0 0 1-1.162-.682 22.045 22.045 0 0 1-2.582-1.9C4.045 12.733 2 10.352 2 7.5a4.5 4.5 0 0 1 8-2.828A4.5 4.5 0 0 1 18 7.5c0 2.852-2.044 5.233-3.885 6.82a22.049 22.049 0 0 1-3.744 2.582l-.019.01-.005.003h-.002a.739.739 0 0 1-.69.001l-.002-.001Z" /></svg>
            </span>
            <div class="flex flex-col gap-1 text-sm leading-relaxed text-gray-600 dark:text-gray-300">
                <h2 class="text-base font-semibold text-gray-900 dark:text-white">Si vuelve a casa gracias a vos, te lo reconocemos</h2>
                <p>
                    Cuando el equipo confirma un reencuentro que empezó con tu avistaje, tu perfil suma una huella de confianza.
                </p>
                @guest
                    <p>Para eso necesitás una cuenta: <a href="{{ route('quick-sighting.claim', ['token' => $formSubmission->event_id]) }}" class="font-medium text-gray-900 underline underline-offset-4 dark:text-white">creala gratis</a>.</p>
                @endguest
            </div>
        </section>

        <details class="group rounded-2xl border border-gray-200 bg-white p-5 dark:border-gray-700 dark:bg-gray-800">
            <summary class="flex cursor-pointer list-none items-center gap-4">
                @if($photoUrl)
                    <img src="{{ $photoUrl }}" alt="Tu foto del avistaje" class="h-12 w-12 rounded-lg object-cover">
                @else
                    <span class="flex h-12 w-12 items-center justify-center rounded-lg bg-gray-100 text-xs text-gray-400 dark:bg-gray-700">Sin foto</span>
                @endif
                <span class="flex flex-1 flex-col">
                    <span class="text-sm font-semibold text-gray-900 dark:text-white">Tu reporte: {{ $speciesLabel }}</span>
                    <span class="text-sm text-gray-500 dark:text-gray-400">
                        {{ $quickSightseeing?->seen_at?->translatedFormat('d M, H:i') }}@if($zone) · {{ $zone }}@endif
                    </span>
                </span>
                <svg class="h-5 w-5 text-gray-400 transition group-open:rotate-180" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.22 8.22a.75.75 0 0 1 1.06 0L10 11.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 9.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" /></svg>
            </summary>
            <div class="mt-4 flex flex-col gap-3 border-t border-gray-100 pt-4 text-sm leading-relaxed text-gray-600 dark:border-gray-700 dark:text-gray-300">
                @if(filled($quickSightseeing?->description))
                    <p class="whitespace-pre-line text-gray-800 dark:text-gray-200">{{ $quickSightseeing->description }}</p>
                @endif
                <p>Podés volver a esta página cuando quieras: seguimos comparando tu avistaje con cada mascota perdida nueva.</p>
                <button type="button" @click="copyLink()" class="dui-btn dui-btn-ghost dui-btn-sm self-start" x-text="copied ? 'Enlace copiado' : 'Copiar el enlace de esta página'"></button>
            </div>
        </details>

        <div x-show="isFinal()" x-cloak class="grid gap-3 sm:grid-cols-2">
            @if(config('biz.whatsapp_channel.enabled'))
                <a href="{{ config('biz.whatsapp_channel.url') }}" target="_blank" rel="noopener" class="flex flex-col gap-1 rounded-2xl border border-gray-200 bg-white p-4 transition hover:border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:hover:border-gray-600">
                    <span class="text-sm font-semibold text-gray-900 dark:text-white">Canal de WhatsApp →</span>
                    <span class="text-sm text-gray-500 dark:text-gray-400">Mascotas perdidas, encontradas y avistadas de tu zona.</span>
                </a>
            @endif
            <a href="{{ config('donations.url') }}" target="_blank" rel="noopener" class="flex flex-col gap-1 rounded-2xl border border-gray-200 bg-white p-4 transition hover:border-gray-300 dark:border-gray-700 dark:bg-gray-800 dark:hover:border-gray-600">
                <span class="text-sm font-semibold text-gray-900 dark:text-white">Hacer una donación →</span>
                <span class="text-sm text-gray-500 dark:text-gray-400">Con tu aporte mantenemos la plataforma funcionando.</span>
            </a>
        </div>
    </div>
</div>

@endsection

@pushonce('scripts')
<script @cspNonce>
function sightingFollowup(config) {
    const FAST_MS = 5000;
    const SLOW_MS = 15000;
    const FAST_FOR_MS = 120000;
    const GIVE_UP_MS = 20 * 60000;
    const FINAL = ['done', 'linked_case', 'waiting_review', 'needs_account'];

    return {
        phase: 'analyzing',
        matches: [],
        totalCount: 0,
        comparedCount: 0,
        caseUrl: null,
        canAnswer: false,
        needsPhone: false,
        showDiscarded: false,
        sending: false,
        formError: null,
        form: { id: null, still_there: '', can_hold: false, shares_contact: false, phone: '' },
        displayLimit: 5,
        loadingAll: false,
        stalled: false,
        copied: false,
        startedAt: Date.now(),
        timer: null,

        init() {
            if (config.initial) {
                this.apply(config.initial);
            }
        },
        apply(data) {
            this.phase = data.phase || this.phase;
            this.matches = data.matches || [];
            this.totalCount = data.total_count || this.matches.length;
            this.comparedCount = data.compared_count || 0;
            this.caseUrl = data.case_url || null;
            this.canAnswer = !!data.can_answer;
            this.needsPhone = !!data.needs_phone;
        },
        start() {
            if (this.isFinal()) {
                return;
            }
            this.startedAt = Date.now();
            this.stalled = false;
            this.tick();
        },
        resume() {
            this.start();
        },
        tick() {
            this.fetchStatus().finally(() => {
                if (this.isFinal()) {
                    return;
                }
                const elapsed = Date.now() - this.startedAt;
                if (elapsed > GIVE_UP_MS) {
                    this.stalled = true;
                    return;
                }
                this.timer = setTimeout(() => this.tick(), elapsed < FAST_FOR_MS ? FAST_MS : SLOW_MS);
            });
        },
        fetchStatus(all = false) {
            return fetch(config.statusUrl + (all ? '?all=1' : ''), { headers: { Accept: 'application/json' } })
                .then(response => response.ok ? response.json() : Promise.reject(response.status))
                .then(data => this.apply(data))
                .catch(() => {});
        },
        showAll() {
            if (this.totalCount > this.matches.length) {
                this.loadingAll = true;
                this.fetchStatus(true).finally(() => {
                    this.loadingAll = false;
                    this.displayLimit = this.matches.length;
                });
                return;
            }
            this.displayLimit = this.matches.length;
        },
        listedMatches() {
            return this.matches.filter(match => this.showDiscarded || match.answer !== 'no');
        },
        visibleMatches() {
            return this.listedMatches().slice(0, this.displayLimit);
        },
        discardedCount() {
            return this.matches.filter(match => match.answer === 'no').length;
        },
        hiddenCount() {
            const discarded = this.showDiscarded ? 0 : this.discardedCount();
            return Math.max(0, this.totalCount - discarded - this.visibleMatches().length);
        },
        openForm(match) {
            this.formError = null;
            this.form = config.offersToHold
                ? { id: match.id, still_there: 'yes', can_hold: true, shares_contact: false, phone: '' }
                : { id: match.id, still_there: '', can_hold: false, shares_contact: false, phone: '' };
        },
        closeForm() {
            this.form = { id: null, still_there: '', can_hold: false, shares_contact: false, phone: '' };
        },
        answer(match, value) {
            this.sending = true;
            this.formError = null;
            const body = value === 'yes'
                ? {
                    answer: 'yes',
                    still_there: this.form.still_there || null,
                    can_hold: this.form.still_there === 'yes' ? this.form.can_hold : null,
                    shares_contact: this.form.shares_contact,
                    phone: this.form.phone || null,
                }
                : { answer: 'no' };

            return fetch(match.answer_url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': config.csrf },
                body: JSON.stringify(body),
            })
                .then(response => response.json().then(data => ({ ok: response.ok, data })))
                .then(({ ok, data }) => {
                    if (!ok) {
                        this.formError = data.errors ? Object.values(data.errors)[0][0] : 'No pudimos guardar tu respuesta. Probá de nuevo.';
                        return;
                    }
                    match.answer = data.answer;
                    match.shared_contact = data.shares_contact;
                    this.closeForm();
                })
                .catch(() => { this.formError = 'No pudimos guardar tu respuesta. Probá de nuevo.'; })
                .finally(() => { this.sending = false; });
        },
        isFinal() {
            return FINAL.includes(this.phase);
        },
        showsSteps() {
            return ['analyzing', 'delayed', 'comparing', 'done'].includes(this.phase);
        },
        steps() {
            const order = { analyzing: 1, delayed: 1, comparing: 2, done: 3 };
            const at = order[this.phase] || 1;
            const state = number => number < at || this.phase === 'done' ? 'done' : (number === at ? 'current' : 'todo');
            const compared = this.comparedCount > 0
                ? (this.comparedCount === 1 ? 'Revisamos 1 mascota perdida cerca' : 'Revisamos ' + this.comparedCount + ' mascotas perdidas cerca')
                : 'Mascotas perdidas cerca de donde la viste';

            return [
                { key: 'photo', number: 1, label: this.phase === 'delayed' ? 'Leyendo tu foto (tarda más de lo normal)' : 'Leyendo tu foto', hint: 'Especie, tamaño y colores', state: state(1) },
                { key: 'compare', number: 2, label: 'Comparando', hint: compared, state: state(2) },
                { key: 'done', number: 3, label: 'Listo', hint: null, state: state(3) },
            ];
        },
        headline() {
            switch (this.phase) {
                case 'delayed': return 'Estamos tardando un poco más';
                case 'needs_account': return 'Falta un paso para buscar a su familia';
                case 'waiting_review': return 'Tu reporte quedó guardado';
                case 'linked_case': return 'Tu avistaje ya está en un caso';
                case 'done': return this.totalCount > 0 ? '¡Encontramos parecidos!' : 'Por ahora no hay parecidos';
                default: return 'Buscando a su familia…';
            }
        },
        subline() {
            switch (this.phase) {
                case 'delayed': return 'Algo demoró el análisis de tu foto. Tu reporte está a salvo.';
                case 'needs_account': return 'Tu reporte ya quedó guardado. Para compararlo en el momento necesitamos saber quién lo envió.';
                case 'waiting_review': return 'No hace falta que esperes en esta página.';
                case 'linked_case': return 'El equipo lo vinculó a la mascota perdida que creemos que viste. ¡Gracias!';
                case 'done': return this.totalCount > 0
                    ? 'Mirá si alguna es la mascota que viste.'
                    : 'Ninguna mascota perdida de la zona se parece lo suficiente. Seguimos comparando tu avistaje con cada una que se publique.';
                default: return 'Comparamos tu foto con las mascotas perdidas de la zona. Suele tardar uno o dos minutos: dejá esta página abierta.';
            }
        },
        decline() {
            this.phase = 'waiting_review';
        },
        copyLink() {
            navigator.clipboard.writeText(config.pageUrl).then(() => {
                this.copied = true;
                setTimeout(() => { this.copied = false; }, 2500);
            });
        },
    };
}
</script>
@endpushonce
