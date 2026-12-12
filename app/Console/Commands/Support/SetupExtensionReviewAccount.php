<?php

namespace App\Console\Commands\Support;

use App\Actions\AcceptTermsAtSignup;
use App\Models\User;
use App\Services\PhotoLookup\ExtensionTokens;
use App\Services\QuickSearch\QuickSearchAccess;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

/**
 * The account store reviewers (addons.mozilla.org) use to test the browser
 * extension: verified, terms recorded and a fresh password printed. Safe to run again before every submission;
 * --revoke closes it after the review (password scrambled, extension
 * disconnected).
 *
 * It never gives the account a role: staff accounts are refused, so a
 * reviewer never gets admin access and a staff password is never reset.
 */
class SetupExtensionReviewAccount extends Command
{
    /**
     * @var string
     */
    protected $signature = 'app:setup-extension-review-account
        {email : Email of the review account (created when missing)}
        {--name=Revisión extensión : Display name for a new account}
        {--password= : Use this password instead of a generated one}
        {--revoke : After the review: scramble the password and disconnect the extension}';

    /**
     * @var string
     */
    protected $description = 'Create or refresh the account browser extension store reviewers test with';

    public function handle(AcceptTermsAtSignup $acceptTerms, QuickSearchAccess $quickSearch): int
    {
        $email = Str::lower(trim((string) $this->argument('email')));

        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->error("Not a valid email: {$email}");

            return self::FAILURE;
        }

        $user = User::query()->where('email', $email)->first();

        if ($user !== null && ($user->roles()->exists() || $user->can('system'))) {
            $this->error("{$email} is a staff account. Use a dedicated email for reviewers.");

            return self::FAILURE;
        }

        if ($this->option('revoke')) {
            return $this->revoke($user, $email);
        }

        $password = (string) ($this->option('password') ?: Str::password(20, symbols: false));
        $created = $user === null;

        $user ??= User::create([
            'name' => (string) $this->option('name'),
            'email' => $email,
            'password' => $password,
            'username' => $this->uniqueUsername(),
        ]);

        $user->forceFill(['password' => $password, 'banned_at' => null, 'ban_reason' => null]);
        $user->email_verified_at ??= now();
        $user->save();

        if ($user->terms_accepted_at === null) {
            $acceptTerms->handle($user, null);
        }

        activity()
            ->performedOn($user)
            ->withProperties(['type' => 'info', 'created' => $created])
            ->log('preparó la cuenta de revisión de la extensión');

        $this->info(($created ? 'Created' : 'Refreshed')." review account #{$user->getKey()}.");
        $this->table(['', ''], [
            ['Email', $email],
            ['Password', $password],
            ['Daily free extension searches', (string) config('biz.extension.daily_free_credits', 6)],
        ]);

        if (! config('biz.photo_similarity.enabled')) {
            $this->warn('Photo search is disabled (biz.photo_similarity.enabled): reviewers will get a 404.');
        }

        if (! $quickSearch->isVisibleTo($user)) {
            $this->warn('Post analysis ("Analizar esta publicación") is not open to verified accounts yet: this account will not see it.');
        }

        $this->newLine();
        $this->line('Paste into "Notes to Reviewer":');
        $this->line("Test account: {$email} / {$password}");

        return self::SUCCESS;
    }

    private function revoke(?User $user, string $email): int
    {
        if ($user === null) {
            $this->error("No account with email {$email}.");

            return self::FAILURE;
        }

        $user->forceFill(['password' => Str::password(40)])->save();
        $disconnected = $user->tokens()->where('name', ExtensionTokens::NAME)->delete();

        activity()
            ->performedOn($user)
            ->withProperties(['type' => 'info', 'tokens' => $disconnected])
            ->log('cerró la cuenta de revisión de la extensión');

        $this->info("Password scrambled and {$disconnected} extension connection(s) removed for #{$user->getKey()}.");

        return self::SUCCESS;
    }

    /**
     * Same "usuario###" shape as sign-up.
     */
    private function uniqueUsername(): string
    {
        do {
            $username = 'usuario'.random_int(10, 9999);
        } while (User::query()->where('username', $username)->exists());

        return $username;
    }
}
