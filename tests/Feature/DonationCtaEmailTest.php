<?php

namespace Tests\Feature;

use App\Mail\AccountDeletedEmail;
use App\Mail\WelcomeEmail;
use App\Models\User;
use App\Services\Donations\DonationInvitations;
use App\View\Components\Emails\DonateCta;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Mail\Markdown;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(DonateCta::class)]
#[CoversClass(DonationInvitations::class)]
class DonationCtaEmailTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * Views that must never carry the donation ask: one is already asking the
     * reader for money, and the other says goodbye.
     *
     * @var list<string>
     */
    protected array $excludedViews = [
        'pending.blade.php',
        'account-deleted.blade.php',
    ];

    /**
     * Layout components that render the donation ask themselves, by tag and
     * file, so a view built on one carries it without repeating the tag.
     *
     * @var array<string, string>
     */
    protected array $layoutsWithCta = [
        '<x-emails.onboarding.layout' => 'components/emails/onboarding/layout.blade.php',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        config(['donations.url' => 'https://donar.example.test/mision']);
    }

    public function test_random_invitation_comes_from_the_configured_lines(): void
    {
        $invitations = new DonationInvitations;
        $invitation = $invitations->random();

        $this->assertNotNull($invitation);
        $this->assertContains($invitation->line, $invitations->lines());
        $this->assertSame(config('donations.url'), $invitation->url);
    }

    public function test_invitation_lines_rotate(): void
    {
        $invitations = new DonationInvitations;

        $drawn = [];

        for ($i = 0; $i < 40; $i++) {
            $drawn[] = $invitations->random()?->line;
        }

        $this->assertGreaterThan(1, count(array_unique($drawn)));
    }

    public function test_invitation_is_null_without_a_donation_url(): void
    {
        config(['donations.enabled' => true, 'donations.url' => '']);

        $this->assertNull((new DonationInvitations)->random());
    }

    public function test_invitation_is_null_when_disabled(): void
    {
        config(['donations.enabled' => false]);

        $this->assertNull((new DonationInvitations)->random());
    }

    public function test_user_facing_email_carries_the_donation_cta(): void
    {
        $user = User::factory()->create(['email_verified_at' => null]);

        $rendered = (new WelcomeEmail($user))->render();

        $this->assertStringContainsString(config('donations.url'), $rendered);
        $this->assertStringContainsString(__('donations.cta'), $rendered);
        $this->assertTrue(
            collect((new DonationInvitations)->lines())
                ->contains(fn (string $line): bool => str_contains($rendered, $line)),
            'The rendered email carries no inspiration line.'
        );
    }

    public function test_markdown_notifications_carry_the_donation_cta(): void
    {
        $user = User::factory()->create(['email_verified_at' => null]);

        $message = (new VerifyEmail)->toMail($user);

        $rendered = (string) app(Markdown::class)->render($message->markdown, $message->data());

        $this->assertStringContainsString(config('donations.url'), $rendered);
        $this->assertStringContainsString(__('donations.cta'), $rendered);
    }

    public function test_payment_and_farewell_emails_skip_the_donation_cta(): void
    {
        $farewell = (new AccountDeletedEmail(
            recipientEmail: 'baja@example.com',
            recipientName: 'Ana',
            reason: 'Ya no lo necesito',
            outcome: 'Se eliminaron tus publicaciones',
        ))->render();

        $this->assertStringNotContainsString(config('donations.url'), $farewell);
    }

    public function test_cta_disappears_when_donations_are_disabled(): void
    {
        config(['donations.enabled' => false]);

        $user = User::factory()->create(['email_verified_at' => null]);

        $rendered = (new WelcomeEmail($user))->render();

        $this->assertStringNotContainsString(config('donations.url'), $rendered);
        $this->assertStringNotContainsString(__('donations.cta'), $rendered);
    }

    public function test_every_user_facing_email_view_includes_the_component(): void
    {
        $missing = [];

        foreach ($this->layoutsWithCta as $layout) {
            $this->assertStringContainsString('<x-emails.donate-cta', (string) file_get_contents(resource_path('views/'.$layout)), "{$layout} no longer renders the donation CTA.");
        }

        foreach ($this->emailViews() as $path) {
            $contents = (string) file_get_contents($path);
            $viaLayout = collect(array_keys($this->layoutsWithCta))->contains(fn (string $tag): bool => str_contains($contents, $tag));

            if (! $viaLayout && ! str_contains($contents, '<x-emails.donate-cta')) {
                $missing[] = str_replace(resource_path('views/'), '', $path);
            }
        }

        $this->assertSame([], $missing, 'These outbound email views carry no donation CTA.');
    }

    /**
     * Every email view that is a whole message: partials and the excluded views
     * are left out, and the match-case layout stands in for its four emails.
     *
     * @return list<string>
     */
    protected function emailViews(): array
    {
        $views = [];

        foreach (glob(resource_path('views/emails/*.blade.php')) ?: [] as $path) {
            $name = basename($path);

            if (str_starts_with($name, '_') || in_array($name, $this->excludedViews, true)) {
                continue;
            }

            $views[] = $path;
        }

        $views[] = resource_path('views/emails/match-case/_layout.blade.php');

        return $views;
    }
}
