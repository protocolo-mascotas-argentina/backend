<?php

namespace Tests\Feature;

use App\Mail\FoundPetOnboardingEmail;
use App\Mail\LostPetOnboardingEmail;
use App\Mail\WelcomeEmail;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversNothing;
use Tests\TestCase;

#[CoversNothing]
class CommunityCtaEmailTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * Whole-message views that invite the reader to walk and to spread calcos.
     * Payment, farewell, confirmation and calco emails stay out on purpose.
     *
     * @var list<string>
     */
    protected array $includedViews = [
        'emails/welcome.blade.php',
        'emails/found-pet-expiry-reminder.blade.php',
        'emails/lost-pet-expiry-reminder.blade.php',
        'emails/matches-alert.blade.php',
        'emails/sighting-match-alert.blade.php',
        'emails/pet-search-reminder-digest.blade.php',
        'emails/post-checkin.blade.php',
        'emails/new-comment.blade.php',
        'emails/user-followup.blade.php',
        'emails/intake-followup.blade.php',
        'emails/posts-linked.blade.php',
        'emails/outreach-plan.blade.php',
        'emails/local-network-invite.blade.php',
        'components/emails/onboarding/layout.blade.php',
    ];

    public function test_widget_links_to_search_walks_and_calco_difusion(): void
    {
        $html = (string) $this->blade('<x-emails.community-cta />');

        $this->assertStringContainsString(route('search-walks.index'), $html);
        $this->assertStringContainsString(route('store.calcos.difusion'), $html);
        $this->assertStringContainsString(__('community_cta.walks.cta'), $html);
        $this->assertStringContainsString(__('community_cta.calcos.cta'), $html);
    }

    public function test_widget_can_leave_out_the_walks_block(): void
    {
        $html = (string) $this->blade('<x-emails.community-cta :walks="false" />');

        $this->assertStringNotContainsString(route('search-walks.index'), $html);
        $this->assertStringNotContainsString(__('community_cta.walks.title'), $html);
        $this->assertStringContainsString(route('store.calcos.difusion'), $html);
    }

    public function test_welcome_email_carries_the_widget(): void
    {
        $user = User::factory()->create(['email_verified_at' => null]);

        $rendered = (new WelcomeEmail($user))->render();

        $this->assertStringContainsString(__('community_cta.walks.cta'), $rendered);
        $this->assertStringContainsString(__('community_cta.calcos.cta'), $rendered);
    }

    public function test_lost_onboarding_skips_the_duplicate_walks_block(): void
    {
        $post = LostPet::factory()->make(['pet_name' => 'Rocky', 'petable_id' => 4821]);

        $rendered = (new LostPetOnboardingEmail($post, 'Laura', 'https://example.com/ficha'))->render();

        $this->assertStringNotContainsString(__('community_cta.walks.cta'), $rendered);
        $this->assertStringContainsString(__('community_cta.calcos.cta'), $rendered);
    }

    public function test_found_onboarding_carries_both_blocks(): void
    {
        $post = FoundPet::factory()->make(['pet_name' => 'Luna', 'petable_id' => 5507]);

        $rendered = (new FoundPetOnboardingEmail($post, 'Laura', 'https://example.com/ficha'))->render();

        $this->assertStringContainsString(__('community_cta.walks.cta'), $rendered);
        $this->assertStringContainsString(__('community_cta.calcos.cta'), $rendered);
    }

    public function test_every_included_email_view_carries_the_widget(): void
    {
        $missing = array_values(array_filter(
            $this->includedViews,
            fn (string $view): bool => ! str_contains((string) file_get_contents(resource_path('views/'.$view)), '<x-emails.community-cta'),
        ));

        $this->assertSame([], $missing, 'These email views carry no community CTA.');
    }
}
