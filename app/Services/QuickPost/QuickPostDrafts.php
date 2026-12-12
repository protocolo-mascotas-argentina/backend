<?php

namespace App\Services\QuickPost;

use App\Enums\FormFunnelStage;
use App\Enums\FormFunnelVariant;
use App\Models\FormFunnelEvent;
use App\Models\FormSubmission;
use App\Models\PostDraft;
use App\Models\User;
use App\Services\Forms\FormFunnel;
use App\Services\Forms\FormTimingService;
use App\Traits\RemembersFormEventIds;
use App\Utils\Enums\FormType;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

/**
 * Keeps the quick post a person is filling in, from the first page view to
 * the moment it is published, across the signup in between.
 *
 * A guest's draft is found again through an encrypted cookie holding its
 * event id; once they log in or register in that browser the draft is
 * claimed by the account, so it can also be found from another device (the
 * phone they opened the verification email on).
 */
class QuickPostDrafts
{
    use RemembersFormEventIds;

    public const COOKIE = 'mm_quick_post';

    public function __construct(
        private FormFunnel $funnel,
        private FormTimingService $formTiming,
    ) {}

    /**
     * The draft this browser or account was filling for this form, if any.
     */
    public function current(Request $request, FormType $formType): ?PostDraft
    {
        $user = $request->user();

        $fromCookie = $this->fromCookie($request);

        if ($fromCookie !== null
            && $fromCookie->form_type === $formType
            && ($fromCookie->user_id === null || $fromCookie->user_id === $user?->id)) {
            return $fromCookie;
        }

        if ($user === null) {
            return null;
        }

        return PostDraft::query()
            ->pending()
            ->where('user_id', $user->id)
            ->where('form_type', $formType)
            ->latest('updated_at')
            ->first();
    }

    /**
     * The draft to show for this form: the one in progress, or a new one.
     */
    public function open(Request $request, FormType $formType): PostDraft
    {
        $draft = $this->current($request, $formType) ?? $this->start($request, $formType);

        $this->rememberEventId($request, $draft->event_id);
        Cookie::queue(self::COOKIE, $draft->event_id, PostDraft::RETENTION_DAYS * 24 * 60);

        return $draft;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public function fill(PostDraft $draft, array $payload, ?User $user): void
    {
        $draft->payload = $payload;
        $draft->user_id ??= $user?->id;
        $draft->save();
    }

    /**
     * Hand this browser's guest draft to the account that just logged in or
     * signed up, along with the funnel rows it opened anonymously.
     */
    public function claim(Request $request, User $user): ?PostDraft
    {
        $draft = $this->fromCookie($request);

        if ($draft === null || $draft->user_id !== null) {
            return null;
        }

        $draft->user()->associate($user)->save();

        FormFunnelEvent::query()
            ->where('event_id', $draft->event_id)
            ->whereNull('user_id')
            ->update(['user_id' => $user->id]);

        $this->funnel->record($draft->event_id, FormFunnelStage::Claimed);

        return $draft;
    }

    /**
     * The filled draft an account still has to publish, newest first.
     */
    public function awaitingPublication(User $user): ?PostDraft
    {
        return PostDraft::query()
            ->pending()
            ->where('user_id', $user->id)
            ->whereNotNull('payload')
            ->latest('updated_at')
            ->first();
    }

    public function markSubmitted(PostDraft $draft, FormSubmission $submission): void
    {
        $draft->formSubmission()->associate($submission);
        $draft->submitted_at = now();
        $draft->save();

        Cookie::queue(Cookie::forget(self::COOKIE));
    }

    private function start(Request $request, FormType $formType): PostDraft
    {
        $draft = PostDraft::query()->create([
            'event_id' => date('Ymd').'-'.$formType->value.'-'.Str::random(20),
            'form_type' => $formType,
            'user_id' => $request->user()?->id,
        ]);

        $this->formTiming->start($draft->event_id);
        $this->funnel->opened($draft->event_id, $formType, $request->user(), FormFunnelVariant::Quick);

        return $draft;
    }

    private function fromCookie(Request $request): ?PostDraft
    {
        $eventId = $request->cookie(self::COOKIE);

        if (! is_string($eventId) || $eventId === '') {
            return null;
        }

        return PostDraft::query()->pending()->where('event_id', $eventId)->first();
    }
}
