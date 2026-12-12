<?php

namespace Tests\Feature;

use App\Enums\NotificationType;
use App\Enums\SocialLeadCertainty;
use App\Enums\SocialLeadVerdict;
use App\Http\Controllers\API\V1\ExtensionSocialLeadController;
use App\Http\Controllers\PetSocialLeadController;
use App\Models\LostPet;
use App\Models\PhotoLookup;
use App\Models\QuickSearch;
use App\Models\SeenPet;
use App\Models\SocialLead;
use App\Models\SocialLeadReport;
use App\Models\User;
use App\Services\PhotoLookup\ExtensionTokens;
use App\Services\SocialLeads\SocialLeads;
use App\Services\SocialLeads\SocialPostUrl;
use App\Utils\Enums\PostStatus;
use App\View\Components\SocialLeads\FamilyCard;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(SocialLeads::class)]
#[CoversClass(SocialPostUrl::class)]
#[CoversClass(ExtensionSocialLeadController::class)]
#[CoversClass(PetSocialLeadController::class)]
#[CoversClass(FamilyCard::class)]
class SocialLeadsTest extends TestCase
{
    use DatabaseTransactions;

    private const FB_POST = 'https://www.facebook.com/groups/123/posts/456/?__cft__[0]=abc&__tn__=R&fbclid=xyz#comments';

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        Permission::findOrCreate(SocialLeads::STAFF_PERMISSION);
        Permission::findOrCreate('system');
    }

    public function test_a_post_attached_from_a_photo_search_reaches_the_family_right_away(): void
    {
        $owner = User::factory()->create();
        $lost = LostPet::factory()->create(['user_id' => $owner->id, 'pet_name' => 'Toby']);
        $finder = User::factory()->create();
        $lookup = $this->lookupFinding($finder, [$lost->petable_id => 0.8312]);
        Sanctum::actingAs($finder, [ExtensionTokens::ABILITY]);

        $this->postJson(route('api.extension.social-leads.store'), [
            'reference' => $lost->petable->reference(),
            'url' => self::FB_POST,
            'certainty' => SocialLeadCertainty::Likely->value,
            'photo_lookup_id' => $lookup->id,
        ])->assertCreated()
            ->assertJsonPath('reference', $lost->petable->reference())
            ->assertJsonPath('created', true);

        $lead = SocialLead::query()->sole();
        $this->assertSame('https://facebook.com/groups/123/posts/456/', $lead->url);
        $this->assertSame('facebook', $lead->platform);
        $this->assertSame(SocialLeadCertainty::Likely, $lead->certainty);
        $this->assertSame(['foto'], $lead->found_by);
        $this->assertEqualsWithDelta(0.8312, $lead->photo_score, 0.0001);
        $this->assertSame($finder->id, $lead->first_reported_by);

        $bell = $owner->notifications()->sole();
        $this->assertSame(NotificationType::SocialLead->value, $bell->data['type']);
        $this->assertStringContainsString('puede ser sobre Toby', $bell->data['body']);
        $this->assertSame(0, $finder->notifications()->count());
        $this->assertDatabaseHas('activity_log', ['causer_id' => $finder->id, 'description' => 'marcó una publicación en redes para revisar']);
    }

    public function test_the_same_post_can_go_to_several_cases_and_reports_add_up_per_case(): void
    {
        $first = LostPet::factory()->create();
        $second = LostPet::factory()->create();
        $finder = User::factory()->create();
        $other = User::factory()->create();
        $lookup = $this->lookupFinding($finder, [$first->petable_id => 0.71, $second->petable_id => 0.75]);
        $search = QuickSearch::factory()->create(['user_id' => $other->id, 'results' => [['kind' => 'lost', 'post_id' => $first->id, 'pet_id' => $first->petable_id, 'score' => 0.6]]]);
        $leads = app(SocialLeads::class);

        $leads->attach($finder, $first->petable, self::FB_POST, SocialLeadCertainty::Maybe, null, $lookup);
        $leads->attach($finder, $second->petable, self::FB_POST, SocialLeadCertainty::Maybe, null, $lookup);
        $again = $leads->attach($finder, $first->petable, 'https://m.facebook.com/groups/123/posts/456/', SocialLeadCertainty::Likely, null, $lookup);
        $lead = $leads->attach($other, $first->petable, self::FB_POST, SocialLeadCertainty::Maybe, $search);

        $this->assertSame(2, SocialLead::query()->count());
        $this->assertTrue($again->is($lead));
        $this->assertSame(2, $lead->reports_count);
        $this->assertSame(SocialLeadCertainty::Likely, $lead->certainty);
        $this->assertSame(['buscador', 'foto'], $lead->found_by);
        $this->assertEqualsWithDelta(0.71, $lead->photo_score, 0.0001);
        $this->assertSame(3, SocialLeadReport::query()->count());
        $this->assertSame(1, $first->user->notifications()->count());
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function badLinks(): array
    {
        return [
            'another site' => ['https://example.com/groups/123/posts/456'],
            'look-alike host' => ['https://facebook.com.evil.test/posts/1'],
            'bare home page' => ['https://www.facebook.com/?fbclid=1'],
        ];
    }

    #[DataProvider('badLinks')]
    public function test_only_facebook_and_instagram_posts_are_kept(string $url): void
    {
        $lost = LostPet::factory()->create();
        $finder = User::factory()->create();
        Sanctum::actingAs($finder, [ExtensionTokens::ABILITY]);

        $this->postJson(route('api.extension.social-leads.store'), $this->payload($lost, $url, $this->lookupFinding($finder, [$lost->petable_id => 0.8])))
            ->assertUnprocessable()
            ->assertJsonPath('reason', 'invalid_url');
    }

    public function test_links_are_read_into_one_form(): void
    {
        $this->assertSame('https://instagram.com/p/Cx1/', SocialPostUrl::parse('https://www.instagram.com/p/Cx1/?igsh=abc&utm_source=ig')?->url);
        $this->assertSame('instagram', SocialPostUrl::parse('https://www.instagram.com/p/Cx1/')?->platform);
        $this->assertSame('https://facebook.com/permalink.php?id=2&story_fbid=1', SocialPostUrl::parse('http://web.facebook.com/permalink.php?story_fbid=1&id=2&mibextid=Nif5oz')?->url);
        $this->assertNull(SocialPostUrl::parse('javascript:alert(1)'));
        $this->assertNull(SocialPostUrl::parse('https://user:pass@facebook.com/posts/1'));
    }

    public function test_the_case_must_have_shown_up_in_the_persons_own_searches(): void
    {
        $lost = LostPet::factory()->create();
        $elsewhere = LostPet::factory()->create();
        $finder = User::factory()->create();
        $someoneElsesLookup = $this->lookupFinding(User::factory()->create(), [$lost->petable_id => 0.9]);
        Sanctum::actingAs($finder, [ExtensionTokens::ABILITY]);

        $this->postJson(route('api.extension.social-leads.store'), $this->payload($lost, self::FB_POST, $this->lookupFinding($finder, [$elsewhere->petable_id => 0.9])))
            ->assertUnprocessable()
            ->assertJsonPath('reason', 'not_in_results');
        $this->postJson(route('api.extension.social-leads.store'), $this->payload($lost, self::FB_POST, $someoneElsesLookup))
            ->assertUnprocessable()
            ->assertJsonPath('reason', 'not_in_results');
        $this->postJson(route('api.extension.social-leads.store'), ['reference' => $lost->petable->reference(), 'url' => self::FB_POST, 'certainty' => 'puede_ser'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('quick_search_id');

        $this->assertSame(0, SocialLead::query()->count());
    }

    public function test_only_open_lost_and_found_cases_take_leads(): void
    {
        $finder = User::factory()->create();
        $closed = LostPet::factory()->create(['status' => PostStatus::REUNITED->value]);
        $seen = SeenPet::factory()->create();
        Sanctum::actingAs($finder, [ExtensionTokens::ABILITY]);

        foreach ([$closed, $seen] as $post) {
            $this->postJson(route('api.extension.social-leads.store'), $this->payload($post, self::FB_POST, $this->lookupFinding($finder, [$post->petable_id => 0.9])))
                ->assertUnprocessable()
                ->assertJsonPath('reason', 'closed_case');
        }

        $this->postJson(route('api.extension.social-leads.store'), ['reference' => 'MMN 999999999', 'url' => self::FB_POST, 'certainty' => 'puede_ser', 'photo_lookup_id' => 1])
            ->assertNotFound();
    }

    public function test_a_person_can_attach_only_so_many_posts_a_day(): void
    {
        config(['biz.social_leads.daily_cap' => 2]);
        $finder = User::factory()->create();
        $posts = LostPet::factory()->count(3)->create();
        $lookup = $this->lookupFinding($finder, $posts->mapWithKeys(fn (LostPet $post): array => [$post->petable_id => 0.8])->all());
        Sanctum::actingAs($finder, [ExtensionTokens::ABILITY]);

        $this->postJson(route('api.extension.social-leads.store'), $this->payload($posts[0], self::FB_POST, $lookup))->assertCreated();
        $this->postJson(route('api.extension.social-leads.store'), $this->payload($posts[1], self::FB_POST, $lookup))->assertCreated();
        $this->postJson(route('api.extension.social-leads.store'), $this->payload($posts[2], self::FB_POST, $lookup))
            ->assertTooManyRequests()
            ->assertJsonPath('reason', 'daily_cap');
    }

    public function test_attaching_needs_a_verified_account_and_the_extension_token(): void
    {
        $lost = LostPet::factory()->create();

        Sanctum::actingAs(User::factory()->unverified()->create(), [ExtensionTokens::ABILITY]);
        $this->postJson(route('api.extension.social-leads.store'), $this->payload($lost, self::FB_POST, PhotoLookup::factory()->create()))->assertForbidden();

        Sanctum::actingAs(User::factory()->create(), ['other']);
        $this->postJson(route('api.extension.social-leads.store'), $this->payload($lost, self::FB_POST, PhotoLookup::factory()->create()))->assertForbidden();
    }

    public function test_the_case_page_shows_leads_to_the_family_and_staff_only(): void
    {
        $owner = User::factory()->create();
        $lost = LostPet::factory()->create(['user_id' => $owner->id]);
        SocialLead::factory()->likely()->create(['pet_id' => $lost->petable_id, 'url' => 'https://facebook.com/groups/9/posts/1/']);
        $staff = User::factory()->create();
        $staff->givePermissionTo(SocialLeads::STAFF_PERMISSION);

        $this->actingAs($owner)->get(route('pet.profile', $lost->petable))
            ->assertOk()
            ->assertSee('Vale la pena revisar')
            ->assertSee('https://facebook.com/groups/9/posts/1/', false)
            ->assertSee('Ya la revisé');

        $this->actingAs($staff)->get(route('pet.profile', $lost->petable))
            ->assertOk()
            ->assertSee('Vale la pena revisar')
            ->assertSee('Ocultar (equipo)')
            ->assertDontSee('Ya la revisé');

        $this->actingAs(User::factory()->create())->get(route('pet.profile', $lost->petable))
            ->assertOk()
            ->assertDontSee('Vale la pena revisar')
            ->assertDontSee('facebook.com/groups/9/posts/1');

        auth()->logout();
        $this->get(route('pet.profile', $lost->petable))
            ->assertOk()
            ->assertDontSee('facebook.com/groups/9/posts/1');
    }

    public function test_the_family_answers_and_can_change_their_mind(): void
    {
        $owner = User::factory()->create();
        $lost = LostPet::factory()->create(['user_id' => $owner->id]);
        $lead = SocialLead::factory()->create(['pet_id' => $lost->petable_id]);

        $this->actingAs(User::factory()->create())
            ->post(route('pet.social-leads.answer', [$lost->petable, $lead]), ['verdict' => 'no_es'])
            ->assertForbidden();

        $this->actingAs($owner)
            ->post(route('pet.social-leads.answer', [$lost->petable, $lead]), ['verdict' => 'no_es'])
            ->assertRedirect(route('pet.profile', $lost->petable).'#vale-la-pena');
        $this->assertSame(SocialLeadVerdict::NotIt, $lead->fresh()->family_verdict);

        $this->get(route('pet.profile', $lost->petable))->assertSee('1 que marcaste como que no es');

        $this->post(route('pet.social-leads.answer', [$lost->petable, $lead]), ['verdict' => '']);
        $this->assertNull($lead->fresh()->family_verdict);

        $otherCase = LostPet::factory()->create(['user_id' => $owner->id]);
        $this->post(route('pet.social-leads.answer', [$otherCase->petable, $lead]), ['verdict' => 'revisada'])->assertNotFound();
    }

    public function test_staff_hide_a_lead_from_the_family(): void
    {
        $owner = User::factory()->create();
        $lost = LostPet::factory()->create(['user_id' => $owner->id]);
        $lead = SocialLead::factory()->create(['pet_id' => $lost->petable_id, 'url' => 'https://facebook.com/groups/9/posts/2/']);
        $staff = User::factory()->create();
        $staff->givePermissionTo(SocialLeads::STAFF_PERMISSION);

        $this->actingAs($owner)->post(route('pet.social-leads.hide', [$lost->petable, $lead]))->assertForbidden();

        $this->actingAs($staff)->post(route('pet.social-leads.hide', [$lost->petable, $lead]), ['hidden' => 1])->assertRedirect();
        $this->assertNotNull($lead->fresh()->hidden_at);

        $this->actingAs($owner)->get(route('pet.profile', $lost->petable))->assertDontSee('facebook.com/groups/9/posts/2');
        $this->actingAs($staff)->get(route('pet.profile', $lost->petable))->assertSee('Oculta para la familia');
    }

    /**
     * @param  array<int, float>  $scores  pet id => similarity
     */
    private function lookupFinding(User $user, array $scores): PhotoLookup
    {
        return PhotoLookup::factory()->for($user)->completed(array_map(
            fn (int $petId, float $score): array => ['kind' => 'lost', 'post_id' => 1, 'pet_id' => $petId, 'score' => $score],
            array_keys($scores),
            $scores,
        ))->create();
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(LostPet|SeenPet $post, string $url, PhotoLookup $lookup): array
    {
        return [
            'reference' => $post->petable->reference(),
            'url' => $url,
            'certainty' => SocialLeadCertainty::Maybe->value,
            'photo_lookup_id' => $lookup->id,
        ];
    }
}
