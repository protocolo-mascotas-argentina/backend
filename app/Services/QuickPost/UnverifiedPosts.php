<?php

namespace App\Services\QuickPost;

use App\Enums\FormFunnelStage;
use App\Enums\NotificationType;
use App\Events\PostRenewed;
use App\Listeners\BroadcastPetToChannel;
use App\Mail\ConfirmEmailToKeepPost;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\PostDraft;
use App\Models\SeenPet;
use App\Models\User;
use App\Services\Forms\FormFunnel;
use App\Services\Notifications\UserNotifier;
use App\Settings\QuickPostSettings;
use App\Utils\Enums\PostStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Mail;

/**
 * A quick post published before its family confirmed their e-mail
 * ({@see QuickPostSettings::$publishBeforeVerify}): live and
 * matched at once, but kept off Telegram and Instagram, reminded once after
 * {@see REMIND_AFTER_HOURS} and hidden (EXPIRED) after {@see HIDE_AFTER_HOURS}.
 * Confirming the e-mail, even later, shows it again with a fresh period and
 * sends what was held.
 *
 * Every mark lives on the post's {@see PostDraft}, matched by event id.
 */
class UnverifiedPosts
{
    public const REMIND_AFTER_HOURS = 24;

    public const HIDE_AFTER_HOURS = 48;

    /**
     * Drafts older than this are left alone, so switching it on never sweeps
     * a backlog.
     */
    private const LOOKBACK_DAYS = 7;

    public function __construct(
        private UserNotifier $notifier,
        private FormFunnel $funnel,
    ) {}

    /**
     * Whether the account holding the post has not confirmed its e-mail yet.
     */
    public function isUnconfirmed(LostPet|FoundPet|SeenPet $post): bool
    {
        $holder = $post->user;

        return $holder instanceof User && ! $holder->hasVerifiedEmail();
    }

    /**
     * Remembers that the Telegram announcement waits for the confirmation.
     */
    public function holdBroadcast(LostPet|FoundPet|SeenPet $post): void
    {
        PostDraft::query()
            ->where('event_id', $post->token)
            ->whereNotNull('submitted_at')
            ->update(['broadcast_held_at' => now()]);
    }

    /**
     * @return array{reminded: int, hidden: int}
     */
    public function sweep(): array
    {
        return ['reminded' => $this->remindDue(), 'hidden' => $this->hideDue()];
    }

    /**
     * The account confirmed its e-mail: show again what was hidden, send what
     * was held and count it on the funnel.
     *
     * @return int posts shown again
     */
    public function release(User $user): int
    {
        $restored = 0;

        PostDraft::query()
            ->where('user_id', $user->id)
            ->whereNotNull('submitted_at')
            ->with('formSubmission.reportable')
            ->each(function (PostDraft $draft) use ($user, &$restored): void {
                $this->funnel->record($draft->event_id, FormFunnelStage::Verified);

                $post = $draft->formSubmission?->reportable;

                if (! $post instanceof LostPet && ! $post instanceof FoundPet) {
                    return;
                }

                if ($draft->hidden_unverified_at !== null) {
                    if ($post->status === PostStatus::EXPIRED->value) {
                        event(new PostRenewed($user, post: $post, quiet: true));
                        $restored++;
                    }

                    $draft->hidden_unverified_at = null;
                }

                if ($draft->broadcast_held_at !== null) {
                    if ($post->fresh()?->status === PostStatus::ACTIVE->value) {
                        app(BroadcastPetToChannel::class)->broadcast($post);
                    }

                    $draft->broadcast_held_at = null;
                }

                $draft->save();
            });

        return $restored;
    }

    private function remindDue(): int
    {
        $reminded = 0;

        $this->due('verify_reminded_at', self::REMIND_AFTER_HOURS)
            ->each(function (PostDraft $draft) use (&$reminded): void {
                $draft->forceFill(['verify_reminded_at' => now()])->save();
                $post = $this->unconfirmedActivePost($draft);

                if ($post === null || blank($post->user->email) || $post->user->email_bounced_at !== null) {
                    return;
                }

                Mail::to($post->user->email)->queue(new ConfirmEmailToKeepPost($post->user, $post));
                $reminded++;
            });

        return $reminded;
    }

    private function hideDue(): int
    {
        $hidden = 0;

        $this->due('hidden_unverified_at', self::HIDE_AFTER_HOURS)
            ->each(function (PostDraft $draft) use (&$hidden): void {
                $post = $this->unconfirmedActivePost($draft);

                if ($post === null) {
                    return;
                }

                $post->status = PostStatus::EXPIRED->value;
                $post->expires_at = now();
                $post->save();

                $draft->forceFill(['hidden_unverified_at' => now()])->save();

                activity()
                    ->performedOn($post)
                    ->withProperties(['type' => 'info', 'event_id' => $draft->event_id])
                    ->log('ocultó el aviso porque nadie confirmó el e-mail en '.self::HIDE_AFTER_HOURS.' horas');

                $this->notifier->send(
                    $post->user,
                    NotificationType::PostLifecycle,
                    'Ocultamos el aviso de '.(trim((string) $post->pet_name) ?: 'tu mascota'),
                    'Confirmá tu e-mail y lo volvemos a mostrar.',
                    route('verification.notice'),
                );

                $hidden++;
            });

        return $hidden;
    }

    /**
     * @return Builder<PostDraft>
     */
    private function due(string $stampColumn, int $afterHours): Builder
    {
        return PostDraft::query()
            ->whereNotNull('submitted_at')
            ->whereNull($stampColumn)
            ->where('submitted_at', '<=', now()->subHours($afterHours))
            ->where('submitted_at', '>=', now()->subDays(self::LOOKBACK_DAYS))
            ->with('formSubmission.reportable.user');
    }

    private function unconfirmedActivePost(PostDraft $draft): LostPet|FoundPet|null
    {
        $post = $draft->formSubmission?->reportable;

        if (! ($post instanceof LostPet || $post instanceof FoundPet)
            || $post->status !== PostStatus::ACTIVE->value
            || ! $this->isUnconfirmed($post)) {
            return null;
        }

        return $post;
    }
}
