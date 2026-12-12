<?php

namespace App\Services\MobileApp;

use App\Actions\AcceptTermsAtSignup;
use App\Actions\CompletePetAttributes;
use App\Enums\BannedIdentifierType;
use App\Http\Requests\MobileApp\StoreAppCaseRequest;
use App\Mail\AppCaseVerificationCode;
use App\Models\AppCaseSubmission;
use App\Models\PostDraft;
use App\Models\User;
use App\Rules\NotBannedEmail;
use App\Services\Bans\BanList;
use App\Services\Posts\FreeLostPostPolicy;
use App\Services\QuickPost\QuickPostPublisher;
use App\Settings\MobileAppSettings;
use App\Utils\Enums\CoatPattern;
use App\Utils\Enums\FormType;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Exception;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\Laravel\Facades\Image;
use RuntimeException;

/**
 * Lost and found cases sent from the phone app, from the moment they arrive
 * to the post they become. Nothing goes public until the family confirms its
 * e-mail with the code we send (or the link beside it): until then the case
 * waits in a {@see PostDraft}, and confirming creates or finds the account
 * and publishes it through {@see QuickPostPublisher}, like any quick post.
 *
 * The code never logs anyone in: it only proves the e-mail, so the post can
 * belong to its account. The link in the same e-mail also logs them in on
 * the site.
 */
class AppCaseSubmissions
{
    public const int CODE_MINUTES = 30;

    public const int LINK_HOURS = 24;

    public const int MAX_CODE_ATTEMPTS = 5;

    public const int MAX_RESENDS = 3;

    public const int DAILY_PER_IP = 10;

    public const int DAILY_PER_KEY = 5;

    public function __construct(
        private MobileAppSettings $settings,
        private BanList $banList,
        private FreeLostPostPolicy $freeLostPosts,
        private QuickPostPublisher $publisher,
        private AcceptTermsAtSignup $acceptTerms,
        private CompletePetAttributes $attributes,
    ) {}

    /**
     * Keeps a new case waiting for its code and mails the code. A phone that
     * sends the same case again gets a fresh token for the one already
     * waiting, so losing the token never strands a case.
     *
     * @return array{token: string, submission: AppCaseSubmission}
     *
     * @throws ValidationException
     */
    public function submit(StoreAppCaseRequest $request): array
    {
        $case = $request->caseData();
        $authorKey = (string) $request->validated('au');
        $email = $request->email();

        $existing = AppCaseSubmission::query()
            ->where('author_key', $authorKey)
            ->where('case_id', (string) $case['id'])
            ->first();

        if ($existing !== null) {
            if ($existing->isVerified()) {
                throw ValidationException::withMessages(['case' => 'Este caso ya está publicado en misionmascota.org.']);
            }

            $token = $this->newToken();
            $existing->forceFill(['token_hash' => AppCaseSubmission::hashToken($token)])->save();

            return ['token' => $token, 'submission' => $existing];
        }

        if (! $this->settings->acceptSubmissions) {
            throw ValidationException::withMessages(['case' => 'Por ahora no estamos recibiendo casos desde la app.']);
        }

        $this->guardRate('ip:'.$request->ip(), self::DAILY_PER_IP);
        $this->guardRate('key:'.$authorKey, self::DAILY_PER_KEY);
        $this->guardAccount($email, $case['kind']);

        $alreadyWaiting = AppCaseSubmission::query()
            ->pending()
            ->where('email', $email)
            ->where('kind', $case['kind'])
            ->exists();

        if ($alreadyWaiting) {
            throw ValidationException::withMessages([
                'email' => 'Ya hay un caso con este e-mail esperando el código. Confirmalo o esperá a que venza para mandar otro.',
            ]);
        }

        $formType = $this->formTypeFor($case);
        $eventId = date('Ymd').'-'.$formType->value.'-'.Str::random(20);
        $photos = $this->stagePhotos($eventId, $request->photos());

        $draft = PostDraft::query()->create([
            'event_id' => $eventId,
            'form_type' => $formType,
            'payload' => $this->payloadFor($case, $request, $photos),
        ]);

        $token = $this->newToken();
        $code = $this->newCode();

        $submission = AppCaseSubmission::query()->create([
            'token_hash' => AppCaseSubmission::hashToken($token),
            'author_key' => $authorKey,
            'case_id' => (string) $case['id'],
            'kind' => $case['kind'],
            'email' => $email,
            'post_draft_id' => $draft->id,
            'code_hash' => Hash::make($code),
            'code_expires_at' => now()->addMinutes(self::CODE_MINUTES),
            'ip_address' => $request->ip(),
        ]);

        RateLimiter::hit($this->rateKey('ip:'.$request->ip()), 86400);
        RateLimiter::hit($this->rateKey('key:'.$authorKey), 86400);

        $this->mailCode($submission, $code);

        return ['token' => $token, 'submission' => $submission];
    }

    /**
     * @throws ValidationException
     */
    public function resend(AppCaseSubmission $submission): void
    {
        if ($submission->isVerified()) {
            return;
        }

        if ($submission->resends >= self::MAX_RESENDS) {
            throw ValidationException::withMessages(['code' => 'Ya te mandamos el código varias veces. Revisá el correo no deseado o escribinos.']);
        }

        $code = $this->newCode();

        $submission->forceFill([
            'code_hash' => Hash::make($code),
            'code_expires_at' => now()->addMinutes(self::CODE_MINUTES),
            'code_attempts' => 0,
            'resends' => $submission->resends + 1,
        ])->save();

        $this->mailCode($submission, $code);
    }

    /**
     * @throws ValidationException
     */
    public function verifyCode(AppCaseSubmission $submission, string $code, Request $request): void
    {
        if ($submission->isVerified()) {
            return;
        }

        if ($submission->code_hash === null || $submission->code_attempts >= self::MAX_CODE_ATTEMPTS) {
            throw ValidationException::withMessages(['code' => 'Ese código ya no sirve. Pedí uno nuevo.']);
        }

        if ($submission->code_expires_at === null || $submission->code_expires_at->isPast()) {
            throw ValidationException::withMessages(['code' => 'El código venció. Pedí uno nuevo.']);
        }

        if (! Hash::check($code, $submission->code_hash)) {
            $submission->increment('code_attempts');
            $left = self::MAX_CODE_ATTEMPTS - $submission->code_attempts;

            throw ValidationException::withMessages([
                'code' => $left > 0
                    ? 'El código no coincide. Te quedan '.$left.' '.($left === 1 ? 'intento' : 'intentos').'.'
                    : 'El código no coincide. Pedí uno nuevo.',
            ]);
        }

        $this->publish($submission, $request);
    }

    /**
     * The link in the e-mail: confirms like the code and hands back the
     * account, so the site can log it in.
     *
     * @throws ValidationException
     */
    public function verifyLink(AppCaseSubmission $submission, Request $request): ?User
    {
        if (! $submission->isVerified()) {
            $this->publish($submission, $request);
        }

        $user = $submission->user;

        return $user !== null && $user->banned_at === null ? $user : null;
    }

    /**
     * What the app shows for its case.
     *
     * @return array{status: string, email: string, resends_left: int, code_expires_at: string|null, failure: string|null, pet_id: int|null, url: string|null, post_status: string|null, heartbeat_at: string|null}
     */
    public function status(AppCaseSubmission $submission): array
    {
        $post = $submission->post();

        return [
            'status' => match (true) {
                $submission->closed_at !== null => 'closed',
                $submission->failure !== null => 'failed',
                ! $submission->isVerified() => 'pending',
                $post === null => 'publishing',
                default => 'published',
            },
            'email' => $this->maskEmail($submission->email),
            'resends_left' => max(0, self::MAX_RESENDS - $submission->resends),
            'code_expires_at' => $submission->isVerified() ? null : $submission->code_expires_at?->toIso8601String(),
            'failure' => $submission->failure,
            'pet_id' => $post?->petable_id,
            'url' => $post?->petable_id ? route('pet.profile', $post->petable_id) : null,
            'post_status' => $post === null ? null : $this->postStatus((string) $post->status),
            'heartbeat_at' => $post?->last_heartbeat_at?->toIso8601String(),
        ];
    }

    /**
     * @throws ValidationException
     */
    private function publish(AppCaseSubmission $submission, Request $request): void
    {
        $draft = $submission->postDraft;

        if ($draft === null) {
            throw ValidationException::withMessages(['code' => 'El caso ya no está guardado. Volvé a mandarlo desde la app.']);
        }

        $user = $this->accountFor($submission->email, trim((string) ($draft->payload['pet_name'] ?? '')), $request);

        $submission->forceFill([
            'user_id' => $user->id,
            'verified_at' => now(),
            'code_hash' => null,
        ])->save();

        $draft->user()->associate($user)->save();

        try {
            $formSubmission = $this->publisher->publish($draft, $user, $request, QuickPostPublisher::APP_FORM_ID_PREFIX);
        } catch (ValidationException $e) {
            $submission->forceFill(['failure' => (string) collect($e->errors())->flatten()->first()])->save();

            throw $e;
        }

        $submission->formSubmission()->associate($formSubmission)->save();

        activity()
            ->causedBy($user)
            ->performedOn($formSubmission)
            ->withProperties(['type' => 'info', 'event_id' => $formSubmission->event_id, 'app_case_id' => $submission->case_id])
            ->log('publicó un caso desde la app');
    }

    /**
     * The account the confirmed e-mail belongs to, or a new one for it.
     * Confirming the code proves the e-mail, so a new account starts
     * verified and an old unverified one becomes verified.
     *
     * @throws ValidationException
     */
    private function accountFor(string $email, string $petName, Request $request): User
    {
        if ($this->banList->blocks(BannedIdentifierType::Email, $email)) {
            throw ValidationException::withMessages(['email' => NotBannedEmail::MESSAGE]);
        }

        $user = User::query()->where('email', $email)->first();

        if ($user !== null) {
            if ($user->banned_at !== null) {
                throw ValidationException::withMessages(['email' => NotBannedEmail::MESSAGE]);
            }

            if (! $user->hasVerifiedEmail()) {
                $user->markEmailAsVerified();
            }

            return $user;
        }

        $user = User::query()->create([
            'name' => $petName === '' ? 'Familia de la app' : 'Familia de '.$petName,
            'email' => $email,
            'password' => Hash::make(Str::random(40)),
            'username' => $this->uniqueUsername(),
        ]);

        $user->markEmailAsVerified();
        $this->acceptTerms->handle($user, $request->ip());

        event(new Registered($user));

        return $user;
    }

    /**
     * @throws ValidationException
     */
    private function guardAccount(string $email, string $kind): void
    {
        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            return;
        }

        if ($user->banned_at !== null) {
            throw ValidationException::withMessages(['email' => NotBannedEmail::MESSAGE]);
        }

        if ($kind === AppCaseSubmission::KIND_LOST && ! $this->freeLostPosts->allows($user)) {
            throw ValidationException::withMessages(['email' => FreeLostPostPolicy::EXHAUSTED_MESSAGE]);
        }
    }

    /**
     * @throws ValidationException
     */
    private function guardRate(string $key, int $max): void
    {
        if (RateLimiter::tooManyAttempts($this->rateKey($key), $max)) {
            throw ValidationException::withMessages(['case' => 'Mandaste muchos casos hoy. Probá de nuevo mañana.']);
        }
    }

    private function rateKey(string $key): string
    {
        return 'app-case-submit:'.$key;
    }

    /**
     * @param  array<string, mixed>  $case
     */
    private function formTypeFor(array $case): FormType
    {
        $isCat = $case['sp'] === 'C';

        return $case['kind'] === AppCaseSubmission::KIND_FOUND
            ? ($isCat ? FormType::FOUND_CAT : FormType::FOUND_DOG)
            : ($isCat ? FormType::LOST_CAT : FormType::LOST_DOG);
    }

    /**
     * The phone's photos, as JPEGs under the event id, the way the form's own
     * upload stages them.
     *
     * @param  list<UploadedFile>  $files
     * @return list<string>
     */
    private function stagePhotos(string $eventId, array $files): array
    {
        $disk = Storage::disk('public');
        $folder = 'uploads/'.$eventId;
        $names = [];
        $seen = [];

        foreach ($files as $file) {
            try {
                $image = Image::decode($file);
                $image->scaleDown(width: 1600);
                $encoded = (string) $image->encode(new JpegEncoder(quality: 85));
            } catch (Exception $e) {
                throw ValidationException::withMessages(['photos' => 'No pudimos leer una de las fotos. Probá con otra.']);
            }

            $hash = md5($encoded);

            if (isset($seen[$hash])) {
                continue;
            }

            $seen[$hash] = true;
            $name = 'photo_'.bin2hex(random_bytes(16)).'.jpg';
            $disk->put($folder.'/'.$name, $encoded);
            $names[] = $name;
        }

        if ($names === []) {
            throw new RuntimeException('No photo was staged for '.$eventId);
        }

        // The same picture sent three times is still one photo.
        if (count($names) < StoreAppCaseRequest::MIN_PHOTOS) {
            $disk->deleteDirectory($folder);

            throw ValidationException::withMessages(['photos' => StoreAppCaseRequest::FEW_PHOTOS]);
        }

        return $names;
    }

    /**
     * The case as the quick post form would have sent it.
     *
     * @param  array<string, mixed>  $case
     * @param  list<string>  $photos
     * @return array<string, mixed>
     */
    private function payloadFor(array $case, StoreAppCaseRequest $request, array $photos): array
    {
        [$year, $month, $day] = array_map('intval', explode('-', (string) $case['date']));
        $species = $case['sp'] === 'C' ? Species::CAT : Species::DOG;
        $palette = $this->attributes->coatPalette($species);

        $colors = array_values(array_filter(
            array_map(fn ($hex) => strtoupper((string) $hex), (array) ($case['colors'] ?? [])),
            fn (string $hex) => in_array($hex, $palette, true),
        ));

        $collar = $case['collar'] ?? 'U';
        $phone = trim((string) $request->validated('phone'));

        return array_filter([
            'source' => 'mm-mobile',
            'app_case_id' => (string) $case['id'],
            'uploaded_photos' => $photos,
            'pet_name' => trim((string) ($case['name'] ?? '')),
            'pet_gender' => $case['sex'],
            'day' => $day,
            'month' => $month,
            'year' => $year,
            'location_state' => trim((string) $case['state']),
            'location_city' => trim((string) ($case['city'] ?? '')),
            'location_zone' => trim((string) ($case['zone'] ?? '')),
            'location_lat' => $case['lat'] ?? null,
            'location_lng' => $case['lng'] ?? null,
            'storytelling' => trim((string) $case['desc']),
            'collar' => $collar,
            'idtag' => $collar === 'Y' ? ($case['idtag'] ?? 'U') : null,
            'pet_size' => $case['size'] ?? null,
            'pet_coat_length' => $case['coat'] ?? null,
            'pet_coat_pattern' => CoatPattern::tryFrom((string) ($case['pat'] ?? ''))?->value,
            'pet_coat_color_1' => $colors[0] ?? null,
            'pet_coat_color_2' => $colors[1] ?? null,
            'pet_coat_color_3' => $colors[2] ?? null,
            'pet_breed' => filled($case['breed'] ?? null) ? trim((string) $case['breed']) : null,
            'pet_neutered' => $case['neu'] ?? null,
            'pet_eyes_color' => $case['eyes'] ?? null,
            'pet_eyes_color_2' => $case['eyes2'] ?? null,
            'pet_tail_length' => $case['tail'] ?? null,
            'contact_phone' => $phone === '' ? null : $phone,
            'privacy_level' => (int) ($request->validated('privacy') ?? 3),
            'instagram_mention' => 'N',
        ], fn ($value) => $value !== null);
    }

    private function mailCode(AppCaseSubmission $submission, string $code): void
    {
        Mail::to($submission->email)->queue(new AppCaseVerificationCode($submission, $code));
    }

    private function newToken(): string
    {
        return Str::random(48);
    }

    private function newCode(): string
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }

    private function maskEmail(string $email): string
    {
        [$local, $domain] = array_pad(explode('@', $email, 2), 2, '');

        return mb_substr($local, 0, 1).str_repeat('•', max(1, min(6, mb_strlen($local) - 1))).'@'.$domain;
    }

    private function postStatus(string $status): string
    {
        return match ($status) {
            PostStatus::ACTIVE->value => 'active',
            PostStatus::REUNITED->value => 'reunited',
            PostStatus::EXPIRED->value => 'expired',
            default => 'closed',
        };
    }

    private function uniqueUsername(): string
    {
        do {
            $username = 'usuario'.random_int(10, 999999);
        } while (User::query()->where('username', $username)->exists());

        return $username;
    }
}
