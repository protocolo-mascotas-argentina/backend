<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\MatchCaseController as AdminMatchCaseController;
use App\Models\Contact;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\MatchCase;
use App\Models\Pet;
use App\Models\PetComparison;
use App\Models\User;
use App\Services\MatchCase\MatchCaseOpener;
use App\Services\MatchCase\MatchCaseOutreach;
use App\Utils\Enums\MatchCaseRole;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(MatchCaseOutreach::class)]
#[CoversClass(AdminMatchCaseController::class)]
class MatchCaseOutreachTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Permission::findOrCreate('manage posts');
    }

    public function test_the_family_is_written_to_about_a_pet_that_may_be_theirs(): void
    {
        $matchCase = $this->openedCase();
        $participant = $matchCase->participantFor(MatchCaseRole::Lost);

        $message = app(MatchCaseOutreach::class)->messageFor($matchCase, $participant);

        $this->assertStringContainsString($matchCase->reference(), $message);
        $this->assertStringContainsString('se parece mucho a Rocco', $message);
        $this->assertStringContainsString('vale la pena que le des una mirada', $message);
        $this->assertStringContainsString($participant->tokenUrl(), $message);
    }

    public function test_the_first_message_never_quotes_the_score(): void
    {
        $matchCase = $this->openedCase();

        foreach ($matchCase->participants as $participant) {
            $message = app(MatchCaseOutreach::class)->messageFor($matchCase, $participant);

            $this->assertStringNotContainsString('92', $message);
            $this->assertStringNotContainsString('%', $message);
            $this->assertStringNotContainsString('similitud', $message);
        }
    }

    public function test_whoever_has_the_pet_in_transit_is_written_to_about_the_family(): void
    {
        $matchCase = $this->openedCase();
        $participant = $matchCase->participantFor(MatchCaseRole::Found);

        $message = app(MatchCaseOutreach::class)->messageFor($matchCase, $participant);

        $this->assertStringContainsString('La mascota que encontraste puede ser Rocco', $message);
        $this->assertStringContainsString($participant->tokenUrl(), $message);
    }

    public function test_the_link_carries_the_phone_of_that_side_only(): void
    {
        $matchCase = $this->openedCase();
        $outreach = app(MatchCaseOutreach::class);

        $this->assertStringStartsWith(
            'https://wa.me/5491155551111?text=',
            (string) $outreach->whatsappLinkFor($matchCase, $matchCase->participantFor(MatchCaseRole::Lost))
        );

        $this->assertStringStartsWith(
            'https://wa.me/5491155552222?text=',
            (string) $outreach->whatsappLinkFor($matchCase, $matchCase->participantFor(MatchCaseRole::Found))
        );
    }

    public function test_a_revoked_token_leaves_nothing_to_send(): void
    {
        $matchCase = $this->openedCase();
        $participant = $matchCase->participantFor(MatchCaseRole::Lost);
        $participant->forceFill(['token_revoked_at' => now()])->save();

        $this->assertNull(app(MatchCaseOutreach::class)->whatsappLinkFor($matchCase, $participant->fresh()));

        $this->actingAs($this->moderator())
            ->get(route('admin.match-cases.show', $matchCase))
            ->assertOk()
            ->assertSee('Enlace revocado: no queda un link con el que pueda responder.');
    }

    public function test_a_side_without_a_phone_gets_no_link(): void
    {
        $matchCase = $this->openedCase();
        $participant = $matchCase->participantFor(MatchCaseRole::Found);
        $participant->contact->update(['mobile' => null]);
        $participant->update(['mobile' => null]);

        $this->assertNull(app(MatchCaseOutreach::class)->whatsappLinkFor($matchCase, $participant->fresh()));
    }

    public function test_the_admin_case_screen_offers_a_button_for_each_side(): void
    {
        $matchCase = $this->openedCase();

        $response = $this->actingAs($this->moderator())->get(route('admin.match-cases.show', $matchCase));

        $response->assertOk()
            ->assertSee('WhatsApp a la familia que busca')
            ->assertSee('WhatsApp a quien la tiene en tránsito')
            ->assertSee('wa.me/5491155551111', false)
            ->assertSee('wa.me/5491155552222', false);
    }

    public function test_the_admin_case_screen_says_when_a_side_has_no_phone(): void
    {
        $matchCase = $this->openedCase();
        $participant = $matchCase->participantFor(MatchCaseRole::Found);
        $participant->contact->update(['mobile' => null]);
        $participant->update(['mobile' => null]);

        $this->actingAs($this->moderator())
            ->get(route('admin.match-cases.show', $matchCase))
            ->assertOk()
            ->assertSee('Sin teléfono: no se puede escribir por WhatsApp.');
    }

    private function moderator(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->givePermissionTo('manage posts');

        return $user;
    }

    private function openedCase(): MatchCase
    {
        return app(MatchCaseOpener::class)->open($this->comparison(), null)->load('participants');
    }

    private function comparison(): PetComparison
    {
        $lostPet = LostPet::factory()->create([
            'contact_id' => Contact::factory()->create([
                'email' => 'perdido@test.com',
                'mobile' => '11 5555 1111',
            ]),
            'petable_id' => Pet::factory()->create(['name' => 'Rocco']),
            'petable_type' => Pet::class,
            'pet_name' => 'Rocco',
            'user_id' => User::factory(),
            'status' => PostStatus::ACTIVE->value,
        ]);

        $foundPet = FoundPet::factory()->create([
            'contact_id' => Contact::factory()->create([
                'email' => 'encontrado@test.com',
                'mobile' => '11 5555 2222',
            ]),
            'status' => PostStatus::ACTIVE->value,
        ]);

        return PetComparison::create([
            'lost_pet_id' => $lostPet->id,
            'found_pet_id' => $foundPet->id,
            'score' => 900,
            'match' => 92,
            'version' => 6,
            'distance' => 4,
        ]);
    }
}
