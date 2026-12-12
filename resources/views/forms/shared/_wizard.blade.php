{{--
    Shared behaviour for the lost and found pet wizards: step navigation,
    per-step validation, browser-side draft, review summary and the AJAX
    submit. The markup of each step lives in the form that includes this.
--}}
@pushonce('head')
<style @cspNonce>
[x-cloak] { display: none !important; }

.is-invalid {
    border-color: #dc3545 !important;
}

.invalid-feedback {
    color: #dc3545;
    font-size: 0.875em;
    margin-top: 0.25rem;
}

/*
    Field chrome inside the wizard only: the shared x-input/x-select/x-textarea
    components draw a 2px border, which reads as a cage once a step stacks half
    a dozen of them. Scoped so the rest of the site keeps its own look.
*/
.pet-wizard input:not([type="checkbox"]):not([type="radio"]),
.pet-wizard select,
.pet-wizard textarea {
    border-width: 1px;
}

@media (max-width: 639px) {
    .pet-wizard .mb-6 {
        margin-bottom: 1.15rem;
    }
}
</style>
@endpushonce

@pushonce('scripts')
<script @cspNonce>
/*
    The one place that actually posts a pet form. The wizard calls it, and so
    does the safety net at the bottom of this file when the wizard never came
    up — the endpoints only answer JSON, so a plain browser POST would land the
    family on a page of raw JSON.
*/
/*
    Only verified accounts may publish, so a session that died while the family
    was filling the form comes back as 401/403/419 instead of a validation
    error. Send them to log in with the form as the intended destination; the
    localStorage draft is deliberately left in place so it is still there when
    they return.
*/
/*
    Set whenever the page navigates away on purpose (an auth bounce, the
    redirect to the published post, a deliberate restart) so the unsaved-work
    guard below stays quiet for it.
*/
window.mmnLeavingIntentionally = false;

window.mmnHandleAuthLapse = function (status) {
    if (status !== 401 && status !== 403 && status !== 419) { return false; }

    window.mmnLeavingIntentionally = true;

    /*
        Reloading the form is what routes them correctly: the page itself is
        behind auth+verified, so the middleware sends a logged-out family to
        the login screen with this form remembered as the intended landing.
    */
    window.alert(status === 403
        ? 'Necesitás verificar tu email antes de publicar. Guardamos lo que cargaste.'
        : 'Tu sesión expiró. Volvé a iniciar sesión y vas a encontrar los datos que cargaste.');

    window.location.href = status === 403
        ? @js(route('verification.notice'))
        : window.location.pathname;

    return true;
};

window.mmnSubmitPetForm = function (form, hooks) {
    hooks = hooks || {};
    const token = form.querySelector('[name="_token"]');

    return fetch(form.getAttribute('action'), {
        method: 'POST',
        body: new FormData(form),
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': token ? token.value : '',
        },
    })
        .then(response => {
            if (window.mmnHandleAuthLapse(response.status)) {
                throw { status: response.status, handled: true };
            }
            if (!response.ok) { throw response; }
            return response.json();
        })
        .then(data => {
            if (hooks.onSuccess) { hooks.onSuccess(data); return; }
            if (data.redirect) { window.location.href = data.redirect; }
        })
        .catch(error => {
            if (hooks.onError) { hooks.onError(error); return; }
            console.error('Pet form submission failed:', error);
            window.alert('No pudimos enviar el formulario. Revisá tu conexión e intentá nuevamente.');
        });
};

function registerPetFormWizard() {
    window.Alpine.data('petFormWizard', (config) => ({
        steps: config.steps,
        validators: config.validators || {},
        review: config.review || [],
        draftKey: 'mmn-form-draft:' + config.draftKey,
        submitLabel: config.submitLabel || 'Publicar aviso',
        funnelUrl: config.funnel || null,
        skipDraftFields: ['_token', 'event_id', 'g-recaptcha-response', 'uploaded_photos[]'],

        index: 0,
        maxVisited: 0,
        stepError: '',
        draftRestored: false,
        summary: [],
        submitting: false,
        submitState: 'idle',
        submitStage: '',
        stageTimers: [],
        stepEnteredAt: null,
        stepSeconds: {},

        /**
         * Publishing takes a few seconds — photos are already staged, but the
         * post, the geocoding and the payment preference are not. Narrate it so
         * the wait reads as progress instead of a frozen button.
         */
        stages: [
            { after: 0, text: 'Enviando los datos del aviso...' },
            { after: 3000, text: 'Guardando las fotos y la ubicación...' },
            { after: 8000, text: 'Casi listo, publicando el aviso...' },
            { after: 16000, text: 'Sigue en curso. No cierres esta página.' },
        ],

        init() {
            // Tells the safety net below that the wizard is running, so it does
            // not submit the form a second time.
            this.$root.dataset.wizardAlive = '1';

            try {
                this.restoreDraft();
            } catch (error) {
                console.error('Could not restore the saved draft:', error);
            }

            this.guardExit();
            this.stepEnteredAt = Date.now();
            this.reportFunnel('step_reached', this.current);
            if (this.draftRestored) { this.reportFunnel('resumed'); }
        },

        /*
            Where families leave the form, for the admin funnel. Fire and
            forget: a lost report must never get in the way of the form, and
            keepalive lets the last one leave even as the tab closes.
        */
        reportFunnel(stage, step, field) {
            if (!this.funnelUrl) { return; }

            const eventId = this.field('event_id');
            const token = this.field('_token');
            if (!eventId || !eventId.value) { return; }

            fetch(this.funnelUrl, {
                method: 'POST',
                keepalive: true,
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': token ? token.value : '',
                },
                body: JSON.stringify({ event_id: eventId.value, stage, step: step || null, field: field || null }),
            }).catch(() => {});
        },

        /**
         * Half-filled reports are the single biggest loss in this funnel. The
         * localStorage draft only rescues someone who comes back in the same
         * browser, so ask before the tab closes on work in progress.
         */
        guardExit() {
            window.addEventListener('beforeunload', (event) => {
                if (window.mmnLeavingIntentionally) { return; }
                if (this.submitting || this.submitState === 'done') { return; }
                /*
                    Nothing is at stake until they move past the first step
                    that asks for data: the instructions step holds no answers
                    at all, and the one after it only untouched defaults (this
                    month, this year).
                */
                if (this.index <= this.firstDataIndex && this.photoCount() === 0) { return; }

                event.preventDefault();
                event.returnValue = '';
            });
        },

        get total() { return this.steps.length; },
        get current() { return this.steps[this.index].id; },
        get isLast() { return this.index === this.total - 1; },
        get firstDataIndex() { return this.steps.findIndex(step => step.id !== 'instrucciones'); },
        get progress() { return Math.round(((this.index + 1) / this.total) * 100); },

        stepIndex(id) {
            return this.steps.findIndex(step => step.id === id);
        },

        scope(id) {
            return this.$root.querySelector('[data-step="' + (id || this.current) + '"]');
        },

        go(id) {
            const target = this.stepIndex(id);
            if (target < 0 || target > this.maxVisited) { return; }
            this.moveTo(target);
        },

        next() {
            if (!this.validateStep()) { return; }
            if (this.index < this.total - 1) { this.moveTo(this.index + 1); }
        },

        back() {
            if (this.index > 0) { this.moveTo(this.index - 1); }
        },

        moveTo(target) {
            this.recordStepTime();
            if (target > this.maxVisited) { this.reportFunnel('step_reached', this.steps[target].id); }
            this.index = target;
            this.maxVisited = Math.max(this.maxVisited, target);
            this.stepError = '';
            if (this.isLast) { this.buildSummary(); }
            this.$nextTick(() => this.$root.scrollIntoView({ behavior: 'smooth', block: 'start' }));
        },

        /*
            How long each step held them, so the funnel shows which question is
            the slow one. Accumulated per step id, since going back and forth
            between two steps is common and each visit counts.
        */
        recordStepTime() {
            if (this.stepEnteredAt === null) { return; }

            const seconds = Math.round((Date.now() - this.stepEnteredAt) / 1000);
            this.stepEnteredAt = Date.now();

            if (seconds < 0) { return; }

            this.stepSeconds[this.current] = (this.stepSeconds[this.current] || 0) + seconds;
        },

        /**
         * The field is built here rather than in each form so both wizards get
         * it, and it stays out of the draft (only typed fields are saved).
         */
        stepTimingsField() {
            let field = this.$root.querySelector('input[name="step_timings"]');

            if (!field) {
                field = document.createElement('input');
                field.type = 'hidden';
                field.name = 'step_timings';
                this.$root.appendChild(field);
            }

            return field;
        },

        // ── Validation ────────────────────────────────────────────────────
        field(name, scope) {
            return (scope || this.$root).querySelector('[name="' + name + '"]');
        },

        markInvalid(el, message) {
            if (!el) { return; }
            el.classList.add('is-invalid');
            if (!el.parentNode.querySelector('.invalid-feedback')) {
                const note = document.createElement('div');
                note.className = 'invalid-feedback';
                note.textContent = message;
                el.parentNode.appendChild(note);
            }
        },

        clearInvalid(scope) {
            const root = scope || this.$root;
            root.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
            root.querySelectorAll('.invalid-feedback').forEach(el => el.remove());
        },

        validateStep() {
            const scope = this.scope();
            const checks = this.validators[this.current] || [];
            if (!scope || checks.length === 0) { return true; }

            this.clearInvalid(scope);
            this.stepError = '';
            let firstInvalid = null;
            let blockedBy = null;

            checks.forEach(check => {
                if (this.passes(check, scope)) { return; }
                if (!blockedBy) { blockedBy = check.rule === 'photos' ? 'photos' : check.field; }
                const el = check.rule === 'photos' ? null : this.errorAnchor(check, scope);
                this.markInvalid(el, check.message);
                if (!firstInvalid) {
                    firstInvalid = el;
                    this.stepError = check.message;
                }
            });

            if (blockedBy) { this.reportFunnel('step_blocked', this.current, blockedBy); }

            if (this.stepError && firstInvalid) {
                firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                firstInvalid.focus({ preventScroll: true });
            }

            return this.stepError === '';
        },

        /**
         * Where to draw the error. A colour picker keeps its value in a hidden
         * input, so pointing at the field itself would attach the message to
         * something nobody can see: `anchor` names a visible element instead.
         */
        errorAnchor(check, scope) {
            if (check.anchor) {
                return (scope || this.$root).querySelector(check.anchor) || this.field(check.field, scope);
            }

            return this.field(check.field, scope);
        },

        /**
         * The colour pickers submit the string 'null' for "sin color", so an
         * emptiness test has to treat it as empty. `reject` lists those values.
         */
        isBlank(value, check) {
            if (value === '') { return true; }

            return Array.isArray(check.reject) && check.reject.includes(value);
        },

        passes(check, scope) {
            if (check.rule === 'photos') {
                return this.photoCount() >= (check.min || 1);
            }

            const el = this.field(check.field, scope);
            if (!el) { return true; }
            const value = (el.value || '').trim();

            if (check.rule === 'checked') { return el.checked === true; }
            if (check.rule === 'required') { return !this.isBlank(value, check); }
            if (check.rule === 'requiredIf') {
                const trigger = this.field(check.other, scope);
                const triggerValue = trigger ? (trigger.value || '').trim() : '';
                if (triggerValue !== check.equals) { return true; }
                return !this.isBlank(value, check);
            }
            if (check.rule === 'min') { return value.length >= check.length; }
            if (check.rule === 'match') {
                const other = this.field(check.other, scope);
                return !other || value === (other.value || '').trim();
            }
            if (check.rule === 'either') {
                const other = this.field(check.other, scope);
                return value !== '' || (other && (other.value || '').trim() !== '');
            }

            return true;
        },

        photoCount() {
            return this.$root.querySelectorAll('input[name="uploaded_photos[]"]').length;
        },

        // ── Draft kept in this browser only ───────────────────────────────
        draftFields() {
            return Array.from(this.$root.elements).filter(el => {
                if (!el.name || this.skipDraftFields.includes(el.name)) { return false; }
                return ['text', 'email', 'tel', 'number', 'url', 'textarea', 'select-one'].includes(el.type);
            });
        },

        saveDraft() {
            const values = {};
            this.draftFields().forEach(el => {
                if (el.value !== '') { values[el.name] = el.value; }
            });

            try {
                window.localStorage.setItem(this.draftKey, JSON.stringify({ savedAt: Date.now(), values }));
            } catch (e) {
                // Private mode or a full quota: the form still works, just without a draft.
            }
        },

        restoreDraft() {
            let draft = null;
            try {
                draft = JSON.parse(window.localStorage.getItem(this.draftKey) || 'null');
            } catch (e) {
                return;
            }
            if (!draft || !draft.values) { return; }

            let restored = 0;
            Object.entries(draft.values).forEach(([name, value]) => {
                const el = this.field(name);
                if (!el || el.value !== '' && el.type !== 'select-one') { return; }
                el.value = value;
                el.dispatchEvent(new Event('change', { bubbles: true }));
                restored++;
            });

            this.draftRestored = restored > 0;
        },

        clearDraft() {
            try {
                window.localStorage.removeItem(this.draftKey);
            } catch (e) {
                // Nothing to clean up.
            }
            this.draftRestored = false;
        },

        discardDraft() {
            this.clearDraft();
            window.mmnLeavingIntentionally = true;
            window.location.reload();
        },

        // ── Review ────────────────────────────────────────────────────────
        buildSummary() {
            this.summary = this.review.map(item => ({
                label: item.label,
                step: item.step,
                value: this.reviewValue(item),
            }));
        },

        reviewValue(item) {
            if (item.kind === 'photos') {
                const count = this.photoCount();
                return count === 1 ? '1 foto' : count + ' fotos';
            }

            const parts = (item.fields || [item.field]).map(name => {
                const el = this.field(name);
                if (!el) { return ''; }
                if (el.type === 'select-one') {
                    return el.selectedIndex >= 0 ? el.options[el.selectedIndex].text.trim() : '';
                }
                return (el.value || '').trim();
            }).filter(part => part !== '');

            const value = parts.join(item.separator || ' · ');

            /* The story runs long; the review row only needs its opening. */
            if (item.truncate && value.length > item.truncate) {
                return value.slice(0, item.truncate).trimEnd() + '…';
            }

            return value;
        },

        // ── Submit ────────────────────────────────────────────────────────
        submit() {
            if (this.submitting) { return; }

            if (typeof window.photoUploaderBusy === 'function' && window.photoUploaderBusy()) {
                window.Swal.fire({
                    title: 'Un momento',
                    text: 'Todavía se están subiendo las fotos. Esperá a que terminen antes de publicar.',
                    icon: 'info',
                    confirmButtonText: 'Ok',
                });
                return;
            }

            window.Swal.fire({
                title: '¿Confirmar publicación?',
                text: 'Revisá que los datos sean correctos antes de continuar.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#4f46e5',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Sí, publicar',
                cancelButtonText: 'Revisar datos',
            }).then(result => {
                if (result.isConfirmed) { this.send(); }
            });
        },

        setSubmitting(state) {
            this.submitting = state;
            this.submitState = state ? 'sending' : 'idle';

            if (state) {
                this.startStages();
                return;
            }

            this.stopStages();
            this.submitStage = '';
        },

        startStages() {
            this.stopStages();
            this.stages.forEach(stage => {
                if (stage.after === 0) {
                    this.submitStage = stage.text;
                    return;
                }
                this.stageTimers.push(window.setTimeout(() => {
                    if (this.submitState === 'sending') { this.submitStage = stage.text; }
                }, stage.after));
            });
        },

        stopStages() {
            this.stageTimers.forEach(timer => window.clearTimeout(timer));
            this.stageTimers = [];
        },

        send() {
            this.clearInvalid();
            this.recordStepTime();
            this.stepTimingsField().value = JSON.stringify(this.stepSeconds);
            this.setSubmitting(true);

            window.mmnSubmitPetForm(this.$root, {
                onSuccess: data => {
                    this.clearDraft();
                    this.stopStages();
                    this.submitState = 'done';
                    this.submitStage = '¡Listo! Publicamos tu aviso. Te llevamos a la ficha...';

                    if (data.redirect) {
                        window.mmnLeavingIntentionally = true;
                        window.setTimeout(() => { window.location.href = data.redirect; }, 1400);
                    } else {
                        this.setSubmitting(false);
                    }
                },
                onError: error => this.handleFailure(error),
            });
        },

        handleFailure(error) {
            this.setSubmitting(false);

            if (error && error.handled) { return; }

            if (error && error.status === 422) {
                error.json().then(payload => this.showServerErrors(payload.errors || {}));
                return;
            }

            window.Swal.fire({
                title: 'Error',
                text: 'Hubo un error. Por favor contactanos por Instagram para ayudarte con la carga del formulario.',
                icon: 'error',
                confirmButtonText: 'Ok',
            });
        },

        /**
         * Server-side validation is the source of truth. When it rejects the
         * form, take the user back to the step that holds the first bad field
         * instead of leaving them on the review with an error they cannot see.
         */
        showServerErrors(errors) {
            let target = null;

            Object.keys(errors).forEach(name => {
                const el = this.field(name.replace(/\.\d+$/, ''));
                if (!el) { return; }
                this.markInvalid(el, errors[name][0]);
                if (!target) { target = el.closest('[data-step]'); }
            });

            const messages = Object.values(errors).map(list => list[0]);

            if (target) {
                const id = target.getAttribute('data-step');
                this.maxVisited = Math.max(this.maxVisited, this.stepIndex(id));
                this.go(id);
                this.stepError = messages[0];
            }

            window.Swal.fire({
                title: 'Revisemos algunos datos',
                html: '<ul style="text-align:left">' + messages.map(m => '<li>' + m + '</li>').join('') + '</ul>',
                icon: 'warning',
                confirmButtonText: 'Ok',
            });
        },
    }));
}

/*
    Alpine boots from a deferred module in the head while this script runs
    during parsing, so alpine:init normally still lies ahead. Register straight
    away if it already started, otherwise nothing would ever wire the wizard up.
*/
if (window.Alpine && window.Alpine.version) {
    registerPetFormWizard();
} else {
    document.addEventListener('alpine:init', registerPetFormWizard);
}

/*
    Safety net. The form binds x-on:submit.prevent="submit()", so if the wizard
    fails to initialise for any reason the click is swallowed and the page just
    sits there — which is exactly what happened in production. When the wizard
    is not alive, fall back to a plain browser POST: slower, no confirmation
    dialog, but the family's report gets through.
*/
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('form.pet-wizard').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (form.dataset.wizardAlive === '1') { return; }

            event.preventDefault();

            if (form.dataset.fallbackSubmitting === '1') { return; }
            form.dataset.fallbackSubmitting = '1';

            console.warn('Pet form wizard did not initialise: submitting without it.');

            const button = form.querySelector('#submitForm');
            if (button) {
                button.disabled = true;
                button.textContent = 'Publicando...';
            }

            const release = function () {
                form.dataset.fallbackSubmitting = '';
                if (button) {
                    button.disabled = false;
                    button.textContent = 'Publicar aviso';
                }
            };

            window.mmnSubmitPetForm(form, {
                onError: function (error) {
                    release();

                    if (error && error.handled) { return; }

                    if (error && error.status === 422 && typeof error.json === 'function') {
                        error.json().then(function (payload) {
                            const messages = Object.values(payload.errors || {}).map(list => list[0]);
                            window.alert('Revisemos algunos datos:\n\n' + messages.join('\n'));
                        });
                        return;
                    }

                    console.error('Pet form submission failed:', error);
                    window.alert('No pudimos enviar el formulario. Revisá tu conexión e intentá nuevamente.');
                },
            });
        });
    });
});

(function () {
    function reportUnexpectedError(error) {
        console.error('Error caught by global handler:', error);
        if (!window.Swal) { return; }
        window.Swal.fire({
            title: 'Disculpas!',
            text: 'Algo salió mal mientras procesamos tu aviso. No te preocupes, envianos un mensaje por Instagram y nos encargamos de resolverlo a la brevedad.',
            icon: 'warning',
            confirmButtonText: 'Ok',
        });
    }

    window.onerror = function (message, source, lineno, colno, error) {
        reportUnexpectedError(error || message);

        return false;
    };

    window.onunhandledrejection = function (event) {
        reportUnexpectedError(event.reason);
    };
})();
</script>
@endpushonce
