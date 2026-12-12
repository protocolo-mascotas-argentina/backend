<x-toggle-section title="Más Privacidad">
    <x-privacy-level-selector />
</x-toggle-section>

<x-input id="contact_name" label="Tu Nombre Completo" name="contact_name" placeholder="Tu Nombre Completo" help="Es la persona a la que nos vamos a dirigir en caso de tener novedades."/>

<x-input id="contact_phone" label="Teléfono" name="contact_phone" placeholder="Teléfono" required/>

<x-input id="contact_phone_confirmation" label="Confirmar Teléfono" name="contact_phone_confirmation" placeholder="Volvé a escribir tu teléfono" required/>

@auth
    <div x-data="{
            accountEmail: @js(auth()->user()->email),
            otherEmail: @js($errors->has('contact_email') || (filled(old('contact_email')) && old('contact_email') !== auth()->user()->email)),
            useOther() {
                this.otherEmail = true;
                this.$refs.emailFields.querySelectorAll('input').forEach(el => { el.value = ''; });
                this.$nextTick(() => document.getElementById('contact_email').focus());
            },
            useAccount() {
                this.otherEmail = false;
                this.$refs.emailFields.querySelectorAll('input').forEach(el => { el.value = this.accountEmail; });
            },
         }"
         data-account-contact-email>
        <div x-show="!otherEmail" class="mb-6 rounded-lg bg-gray-50 p-4 text-sm text-gray-700 dark:bg-gray-700/50 dark:text-gray-200">
            <p class="font-semibold text-gray-900 dark:text-gray-100">Email</p>
            <p class="mt-1">Te vamos a escribir a <strong>{{ auth()->user()->email }}</strong>, el email de tu cuenta.</p>
            <button type="button" @click="useOther()" class="mt-2 font-semibold text-indigo-600 underline hover:text-indigo-500 dark:text-indigo-400">Usar otro email</button>
        </div>

        <div x-show="otherEmail" x-cloak x-ref="emailFields">
            <x-input id="contact_email" label="Email" name="contact_email" type="email" placeholder="Email" :default="auth()->user()->email" required/>

            <x-input id="contact_email_confirmation" label="Confirmá tu Email" name="contact_email_confirmation" type="email" placeholder="Volvé a escribir tu Email" :default="auth()->user()->email" required/>

            <button type="button" @click="useAccount()" class="-mt-4 mb-6 text-sm font-semibold text-indigo-600 underline hover:text-indigo-500 dark:text-indigo-400">Usar el email de mi cuenta</button>
        </div>
    </div>
@else
    <x-input id="contact_email" label="Email" name="contact_email" type="email" placeholder="Email" required/>

    <x-input id="contact_email_confirmation" label="Confirmá tu Email" name="contact_email_confirmation" type="email" placeholder="Volvé a escribir tu Email" required/>
@endauth

<x-input id="contact_instagram" label="Instagram (opcional)" name="contact_instagram" placeholder="tu.usuario" />
