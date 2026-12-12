<?php

namespace App\Services\QuickPost;

use App\Enums\PetPostKind;
use App\Events\FormSubmitted;
use App\Jobs\ProcessFormSubmissionJob;
use App\Models\FormSubmission;
use App\Models\PostDraft;
use App\Models\User;
use App\Services\Forms\FormTimingService;
use App\Services\Posts\FreeLostPostPolicy;
use App\Settings\QuickPostSettings;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Turns a filled quick post into the same form submission the step-by-step
 * wizard sends, so processing, matching and everything after it never know
 * which form the family used.
 *
 * The quick form asks for less, so this fills in what the processors read
 * without a default: the contact from the account, the address parts the
 * family skipped, and an empty name on a found pet.
 */
class QuickPostPublisher
{
    /**
     * Prefix of the form id written on every quick submission, which is how
     * the daily limit tells them from wizard submissions.
     */
    public const FORM_ID_PREFIX = 'quick-';

    /**
     * Prefix of the form id written on cases sent from the phone app
     * (mm-mobile), which count toward the same daily limit.
     */
    public const APP_FORM_ID_PREFIX = 'app-';

    /**
     * Payload keys the processors read without a fallback, with the value a
     * quick post sends when the family left them out.
     *
     * @var array<string, mixed>
     */
    private const REQUIRED_DEFAULTS = [
        'pet_name' => '',
        'location_zone' => '',
        'location_postal_code' => null,
        'location_street' => null,
        'location_number' => null,
        'location_extra' => null,
        'contact_phone' => null,
    ];

    public function __construct(
        private QuickPostDrafts $drafts,
        private QuickPostSettings $settings,
        private FreeLostPostPolicy $freeLostPosts,
        private FormTimingService $formTiming,
    ) {}

    public function publish(PostDraft $draft, User $user, Request $request, string $formIdPrefix = self::FORM_ID_PREFIX): FormSubmission
    {
        $kind = $draft->kind();

        $this->guardDailyLimit($user);

        if ($kind === PetPostKind::Lost && ! $this->freeLostPosts->allows($user)) {
            throw ValidationException::withMessages(['quick_post' => FreeLostPostPolicy::EXHAUSTED_MESSAGE]);
        }

        $payload = $this->payloadFor($draft, $user);

        $submission = FormSubmission::query()->updateOrCreate([
            'event_id' => $draft->event_id,
        ], [
            'type' => $draft->form_type->value,
            'form_id' => $formIdPrefix.$kind->value.'-v1',
            'payload' => json_encode($payload),
            'user_id' => $user->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            ...$this->formTiming->attributesFor($draft->event_id),
        ]);

        if (filled($payload['contact_phone'] ?? null) && $user->phone !== $payload['contact_phone']) {
            $user->phone = $payload['contact_phone'];
            $user->save();
        }

        $this->drafts->markSubmitted($draft, $submission);

        event(new FormSubmitted($submission));

        ProcessFormSubmissionJob::dispatch($submission)->onQueue('form-processing');

        activity()
            ->causedBy($user)
            ->performedOn($submission)
            ->withProperties(['type' => 'info', 'event_id' => $submission->event_id])
            ->log('publicó un aviso rápido de '.mb_strtolower($draft->form_type->label()));

        return $submission;
    }

    /**
     * Quick and app submissions this account sent today, which the daily
     * limit caps.
     */
    public function sentToday(User $user): int
    {
        return FormSubmission::query()
            ->where('user_id', $user->id)
            ->where(fn ($query) => $query
                ->where('form_id', 'like', self::FORM_ID_PREFIX.'%')
                ->orWhere('form_id', 'like', self::APP_FORM_ID_PREFIX.'%'))
            ->where('created_at', '>=', now()->startOfDay())
            ->count();
    }

    private function guardDailyLimit(User $user): void
    {
        if ($this->sentToday($user) < $this->settings->dailyLimit) {
            return;
        }

        throw ValidationException::withMessages([
            'quick_post' => 'Ya publicaste '.$this->settings->dailyLimit.' avisos hoy. Si necesitás publicar otro, escribinos por WhatsApp.',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function payloadFor(PostDraft $draft, User $user): array
    {
        $payload = (array) $draft->payload;

        $photos = array_values(array_filter(
            (array) ($payload['uploaded_photos'] ?? []),
            fn ($name) => is_string($name) && Storage::disk('public')->exists('uploads/'.$draft->event_id.'/'.$name),
        ));

        if ($photos === []) {
            throw ValidationException::withMessages([
                'uploaded_photos' => 'Las fotos ya no están disponibles. Volvé a subir al menos una.',
            ]);
        }

        $payload = array_filter($payload, fn ($value) => $value !== null);

        if (filled($payload['pet_coat_color_1'] ?? null)) {
            $payload['pet_coat_color_2'] ??= $payload['pet_coat_color_1'];
            $payload['pet_coat_color_3'] ??= $payload['pet_coat_color_2'];
        }

        return array_merge(self::REQUIRED_DEFAULTS, $payload, [
            'event_id' => $draft->event_id,
            'contact_name' => $user->name,
            'contact_email' => $user->email,
            'uploaded_photos' => $photos,
        ]);
    }
}
