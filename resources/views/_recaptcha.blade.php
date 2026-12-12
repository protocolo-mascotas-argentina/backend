@if (config('recaptcha.enabled'))
    <div class="mt-4 p-4">
        {!! NoCaptcha::display() !!}
        <x-input-error :messages="$errors->get('g-recaptcha-response')" class="mt-2" />
    </div>
@endif
