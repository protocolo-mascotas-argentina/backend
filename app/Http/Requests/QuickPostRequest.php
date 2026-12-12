<?php

namespace App\Http\Requests;

use App\Actions\CompletePetAttributes;
use App\Enums\PetPostKind;
use App\Http\Controllers\QuickPostController;
use App\Models\User;
use App\Rules\ArgentinePhoneNumber;
use App\Rules\NotBannedEmail;
use App\Utils\Instagram\InstagramHandle;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * The quick lost or found form: photos, sex, when, where, the story, the
 * collar and a phone. Everything else is asked once the post is up.
 *
 * A guest also gets the account on the same form: an e-mail and a password
 * log into the account that has it or create one (with a name), and
 * "Continuar con Google" keeps the draft while Google answers.
 */
class QuickPostRequest extends FormRequest
{
    use HasStagedPhotoRules;

    public const GOOGLE = 'google';

    public function authorize(): bool
    {
        return true;
    }

    public function kind(): PetPostKind
    {
        return PetPostKind::from((string) $this->route('kind'));
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $isLost = $this->kind() === PetPostKind::Lost;

        return [
            'event_id' => ['required', 'string', 'size:32'],
            'uploaded_photos' => ['required', 'array', 'min:1', 'max:'.config('biz.form_photos.max')],
            'uploaded_photos.*' => ['required', 'string', 'distinct', 'regex:/^photo_[a-f0-9]{32}\.jpg$/'],
            'pet_name' => $isLost ? ['required', 'string', 'max:60'] : ['nullable', 'string', 'max:60'],
            'pet_gender' => ['required', Rule::in($isLost ? ['F', 'M'] : ['F', 'M', 'U'])],
            'day' => ['required', 'integer', 'min:1', 'max:31'],
            'month' => ['required', 'integer', 'min:1', 'max:12'],
            'year' => ['required', 'integer', 'min:2014', 'max:'.date('Y')],
            'location_state' => ['required', 'string', 'max:100'],
            'location_city' => ['required', 'string', 'max:100'],
            'location_zone' => ['nullable', 'string', 'max:100'],
            'location_postal_code' => ['nullable', 'string', 'between:4,8'],
            'location_street' => ['nullable', 'string', 'max:100'],
            'location_number' => ['nullable', 'required_with:location_street', 'integer'],
            'location_extra' => ['nullable', 'string', 'max:255'],
            'location_lat' => ['nullable', 'required_with:location_lng', 'numeric', 'between:-56,-21'],
            'location_lng' => ['nullable', 'required_with:location_lat', 'numeric', 'between:-74,-53'],
            'storytelling' => ['required', 'string', 'min:'.config('biz.form_story.min'), 'max:5000'],
            'collar' => ['required', Rule::in(['Y', 'N', 'U'])],
            'idtag' => ['nullable', 'required_if:collar,Y', Rule::in(['Y', 'N', 'U'])],
            'pet_size' => ['nullable', 'integer', 'between:1,5'],
            'pet_coat_color_1' => ['nullable', Rule::in(app(CompletePetAttributes::class)->coatPalette(QuickPostController::SPECIES[$this->route('species')] ?? null))],
            'duplicate_dismissed' => ['nullable', Rule::in(['Y'])],
            'contact_phone' => ['required', 'string', 'max:32', new ArgentinePhoneNumber],
            'contact_instagram' => ['nullable', 'string', 'max:60', 'regex:/^[A-Za-z0-9._]{1,30}$/'],
            'instagram_mention' => ['nullable', 'boolean'],
            'account' => ['nullable', Rule::in([self::GOOGLE])],
            'account_email' => [Rule::requiredIf(fn () => $this->signsInWithPassword()), 'nullable', 'string', 'email', 'max:255', new NotBannedEmail('publicación rápida')],
            'account_password' => [Rule::requiredIf(fn () => $this->signsInWithPassword()), 'nullable', 'string', 'max:255', Rule::when(fn () => $this->createsAccount(), ['min:8'])],
            'account_name' => [Rule::requiredIf(fn () => $this->createsAccount()), 'nullable', 'string', 'max:255'],
            'g-recaptcha-response' => $this->createsAccount() && config('recaptcha.enabled') ? ['required', 'captcha'] : ['nullable'],
        ];
    }

    /**
     * A guest who chose to sign in with Google, after the draft is kept.
     */
    public function wantsGoogle(): bool
    {
        return $this->user() === null && $this->input('account') === self::GOOGLE;
    }

    /**
     * A guest who gave an e-mail that has no account yet.
     */
    public function createsAccount(): bool
    {
        return $this->signsInWithPassword()
            && filled($this->input('account_email'))
            && $this->accountForEmail() === null;
    }

    public function accountForEmail(): ?User
    {
        return User::query()->where('email', (string) $this->input('account_email'))->first();
    }

    private function signsInWithPassword(): bool
    {
        return $this->user() === null && ! $this->wantsGoogle();
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'uploaded_photos.required' => 'Subí al menos una foto.',
            'uploaded_photos.min' => 'Subí al menos una foto.',
            'uploaded_photos.max' => 'Podés subir hasta '.config('biz.form_photos.max').' fotos.',
            'uploaded_photos.*.regex' => 'Una de las fotos no es válida. Volvé a subirla.',
            'uploaded_photos.*.distinct' => 'Subiste la misma foto más de una vez.',
            'pet_name.required' => 'Escribí el nombre de tu mascota.',
            'pet_gender.required' => 'Elegí si es macho o hembra.',
            'pet_gender.in' => 'Elegí si es macho o hembra.',
            'day.required' => 'Elegí cuándo pasó.',
            'location_state.required' => 'Elegí la provincia.',
            'location_city.required' => 'Completá la ciudad.',
            'location_number.required_with' => 'Si ponés la calle, poné también la altura.',
            'location_lat.required_with' => 'El punto del mapa quedó a medias. Volvé a marcarlo o quitá el pin.',
            'location_lng.required_with' => 'El punto del mapa quedó a medias. Volvé a marcarlo o quitá el pin.',
            'location_lat.between' => 'El punto del mapa tiene que estar en Argentina.',
            'location_lng.between' => 'El punto del mapa tiene que estar en Argentina.',
            'storytelling.required' => 'Contanos qué pasó: es lo que leen los grupos de búsqueda.',
            'storytelling.min' => 'Contá un poco más, con al menos una frase (:min caracteres).',
            'collar.required' => 'Contanos si llevaba collar. Si no sabés, elegí «No sé».',
            'idtag.required_if' => 'Contanos si el collar tenía chapita.',
            'contact_phone.required' => 'Dejanos un teléfono para que te puedan avisar.',
            'contact_instagram.regex' => 'Escribí sólo tu usuario de Instagram, por ejemplo familia.toby.',
            'pet_size.between' => 'Elegí uno de los tamaños.',
            'pet_coat_color_1.in' => 'Elegí uno de los colores.',
            'account_email.required' => 'Escribí tu e-mail: ahí te avisamos de las coincidencias.',
            'account_email.email' => 'Revisá el e-mail: parece que le falta algo.',
            'account_password.required' => 'Escribí una contraseña.',
            'account_password.min' => 'Elegí una contraseña de al menos 8 caracteres.',
            'account_name.required' => 'Escribí tu nombre.',
            'g-recaptcha-response.required' => 'Marcá «No soy un robot».',
            'g-recaptcha-response.captcha' => 'Volvé a marcar «No soy un robot».',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $date = Carbon::createFromDate((int) $this->input('year'), (int) $this->input('month'), (int) $this->input('day'));

            if ($date->isFuture()) {
                $validator->errors()->add('day', 'La fecha no puede ser futura.');
            }

            $this->validateStagedPhotos($validator);
        });
    }

    /**
     * People paste their profile link or type the @; keep only the username.
     * E-mails are compared as typed lowercase, like the register form.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('contact_instagram')) {
            $this->merge(['contact_instagram' => InstagramHandle::normalize((string) $this->input('contact_instagram'))]);
        }

        if ($this->has('account_email')) {
            $this->merge(['account_email' => mb_strtolower(trim((string) $this->input('account_email')))]);
        }
    }

    /**
     * What the person typed about the case, as the draft keeps it: the
     * account fields never reach it.
     *
     * @return array<string, mixed>
     */
    public function draftPayload(): array
    {
        return collect($this->validated())
            ->except(['event_id', 'account', 'account_email', 'account_password', 'account_name', 'g-recaptcha-response'])
            ->put('contact_phone', trim((string) $this->validated('contact_phone')))
            ->put('instagram_mention', filled($this->validated('contact_instagram')) && $this->boolean('instagram_mention') ? 'Y' : 'N')
            ->all();
    }
}
