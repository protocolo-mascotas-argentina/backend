<?php

namespace App\Services\Intake;

use App\Enums\UserIdentity;
use App\Enums\UserIntent;
use App\Models\FormSubmission;
use App\Models\UserIntake;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Figures behind the "contanos sobre vos" admin page: what people answered,
 * how many answered or kept snoozing, the business leads and who is waiting
 * on the manual follow-up email.
 */
class IntakeReport
{
    /**
     * @return array<string, int> intent value => answers that picked it
     */
    public function intentCounts(?Carbon $since = null): array
    {
        $counts = [];

        foreach (UserIntent::cases() as $intent) {
            $counts[$intent->value] = $this->answered($since)->whereJsonContains('intents', $intent->value)->count();
        }

        return $counts;
    }

    /**
     * @return array<string, int> identity value => answers
     */
    public function identityCounts(?Carbon $since = null): array
    {
        $grouped = $this->answered($since)
            ->selectRaw('identity, count(*) as total')
            ->groupBy('identity')
            ->pluck('total', 'identity');

        return collect(UserIdentity::cases())
            ->mapWithKeys(fn (UserIdentity $identity): array => [$identity->value => (int) ($grouped[$identity->value] ?? 0)])
            ->all();
    }

    /**
     * @return array{asked: int, answered: int, answered_after_snooze: int, snoozing: int}
     */
    public function rates(?Carbon $since = null): array
    {
        $base = fn (): Builder => UserIntake::query()->when($since, fn (Builder $query) => $query->where('created_at', '>=', $since));

        return [
            'asked' => $base()->count(),
            'answered' => $base()->whereNotNull('answered_at')->count(),
            'answered_after_snooze' => $base()->whereNotNull('answered_at')->where('snooze_count', '>', 0)->count(),
            'snoozing' => $base()->whereNull('answered_at')->where('snooze_count', '>', 0)->count(),
        ];
    }

    /**
     * @return Builder<UserIntake>
     */
    public function leads(?UserIdentity $identity = null): Builder
    {
        return UserIntake::query()
            ->answered()
            ->with('user')
            ->whereIn('identity', array_map(fn (UserIdentity $business): string => $business->value, UserIdentity::businesses()))
            ->when($identity, fn (Builder $query) => $query->where('identity', $identity->value))
            ->latest('answered_at');
    }

    /**
     * What new accounts wrote about themselves on the signup step, newest
     * first, for spotting suspicious profiles.
     *
     * @return Builder<UserIntake>
     */
    public function signupStatements(): Builder
    {
        return UserIntake::query()
            ->whereNotNull('about')
            ->whereHas('user')
            ->with('user')
            ->latest('answered_at');
    }

    /**
     * Said they lost or found a pet, still posted no lost or found case (a
     * sighting is not theirs) and were not emailed yet. The email is only ever sent by hand from the admin page.
     *
     * @return Builder<UserIntake>
     */
    public function followupCandidates(): Builder
    {
        return UserIntake::query()
            ->answered()
            ->whereNull('followup_sent_at')
            ->where(function (Builder $query): void {
                foreach (UserIntent::cases() as $intent) {
                    if ($intent->hasPendingCase()) {
                        $query->orWhereJsonContains('intents', $intent->value);
                    }
                }
            })
            ->whereHas('user', fn (Builder $user) => $user
                ->whereNotNull('email')
                ->whereNull('email_bounced_at')
                ->whereNull('banned_at')
                ->whereNull('anonymized_at')
                ->doesntHave('lostPets')
                ->doesntHave('foundPets')
                ->whereNotIn('users.id', FormSubmission::withTrashed()
                    ->whereNotNull('user_id')
                    ->whereNotIn('type', IntakeGate::SIGHTING_FORM_TYPES)
                    ->select('user_id')))
            ->with('user')
            ->oldest('answered_at');
    }

    /**
     * @return Builder<UserIntake>
     */
    private function answered(?Carbon $since): Builder
    {
        return UserIntake::query()
            ->answered()
            ->when($since, fn (Builder $query) => $query->where('answered_at', '>=', $since));
    }
}
