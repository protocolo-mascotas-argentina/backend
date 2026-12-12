<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\OutreachPlanController;
use App\Http\Controllers\PetOutreachController;
use App\Mail\OutreachPlanEmail;
use App\Models\Contact;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\OutreachPlan;
use App\Models\OutreachTarget;
use App\Models\Pet;
use App\Models\SocialGroup;
use App\Models\User;
use App\Services\Outreach\BuildOutreachPlan;
use App\Services\Outreach\SendOutreachPlanEmail;
use App\Utils\Enums\OutreachTargetStatus;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(PetOutreachController::class)]
#[CoversClass(OutreachPlanController::class)]
#[CoversClass(BuildOutreachPlan::class)]
#[CoversClass(SendOutreachPlanEmail::class)]
class OutreachPlanTest extends TestCase
{
    use DatabaseTransactions;

    private const OBELISCO_LAT = -34.6037;

    private const OBELISCO_LNG = -58.3816;

    private function moderator(): User
    {
        $user = User::factory()->create();
        Permission::findOrCreate('manage social groups');
        $user->givePermissionTo('manage social groups');

        return $user;
    }

    private function caseAtObelisco(?User $owner = null): Pet
    {
        $pet = Pet::factory()->create(['species' => Species::DOG->value]);

        LostPet::factory()->create([
            'location_id' => Location::factory()->create([
                'lat' => self::OBELISCO_LAT,
                'lng' => self::OBELISCO_LNG,
            ])->id,
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'user_id' => $owner?->id,
            'contact_id' => Contact::factory()->create(['email' => 'familia@example.com'])->id,
        ]);

        return $pet->refresh();
    }

    private function groupCoveringObelisco(string $name = 'Perdidos CABA'): SocialGroup
    {
        return SocialGroup::factory()
            ->at(self::OBELISCO_LAT, self::OBELISCO_LNG, 10)
            ->create(['name' => $name]);
    }

    public function test_a_moderator_builds_the_plan_from_the_groups_covering_the_case(): void
    {
        $covering = $this->groupCoveringObelisco();
        SocialGroup::factory()->at(-32.9442, -60.6505, 20)->create(['name' => 'Perdidos Rosario']);

        $pet = $this->caseAtObelisco();

        $this->actingAs($this->moderator())
            ->post(route('admin.outreach.store'), ['mmn' => $pet->id])
            ->assertRedirect(route('pet.outreach.show', $pet));

        $plan = OutreachPlan::where('pet_id', $pet->id)->firstOrFail();

        $this->assertSame([$covering->id], $plan->targets->pluck('social_group_id')->all());
        $this->assertSame(OutreachTargetStatus::PENDING, $plan->targets->first()->status);
    }

    public function test_rebuilding_keeps_the_moderator_edits(): void
    {
        $suggested = $this->groupCoveringObelisco();
        $pet = $this->caseAtObelisco();
        $moderator = $this->moderator();
        $builder = app(BuildOutreachPlan::class);

        $plan = $builder->handle($pet, $moderator);
        $target = $plan->targets->firstOrFail();

        $this->actingAs($moderator)
            ->delete(route('pet.outreach.targets.destroy', [$pet, $target]))
            ->assertRedirect();

        $builder->handle($pet, $moderator);

        $this->assertSame(0, OutreachTarget::where('outreach_plan_id', $plan->id)->count());
        $this->assertSame(1, OutreachTarget::withTrashed()->where('social_group_id', $suggested->id)->count());
    }

    public function test_a_moderator_adds_a_group_by_hand(): void
    {
        $pet = $this->caseAtObelisco();
        $moderator = $this->moderator();
        app(BuildOutreachPlan::class)->handle($pet, $moderator);

        $group = SocialGroup::factory()->create(['name' => 'Grupo elegido a mano']);

        $this->actingAs($moderator)
            ->post(route('pet.outreach.attach', $pet), ['social_group_id' => $group->id])
            ->assertRedirect();

        $this->assertTrue(
            OutreachTarget::whereRelation('plan', 'pet_id', $pet->id)
                ->where('social_group_id', $group->id)
                ->exists()
        );
    }

    public function test_the_owner_marks_a_group_as_published(): void
    {
        $owner = User::factory()->create();
        $this->groupCoveringObelisco();
        $pet = $this->caseAtObelisco($owner);
        $plan = app(BuildOutreachPlan::class)->handle($pet, $this->moderator());
        $target = $plan->targets->firstOrFail();

        $this->actingAs($owner)
            ->postJson(route('pet.outreach.targets.status', [$pet, $target]), [
                'status' => OutreachTargetStatus::PUBLISHED->value,
            ])
            ->assertOk()
            ->assertJsonPath('published_count', 1)
            ->assertJsonPath('pending_count', 0);

        $target->refresh();

        $this->assertTrue($target->isPublished());
        $this->assertSame($owner->id, $target->published_by);
        $this->assertNotNull($target->published_at);
    }

    public function test_unmarking_clears_the_publication_trace(): void
    {
        $owner = User::factory()->create();
        $this->groupCoveringObelisco();
        $pet = $this->caseAtObelisco($owner);
        $plan = app(BuildOutreachPlan::class)->handle($pet, $this->moderator());
        $target = $plan->targets->firstOrFail();
        $target->update(['status' => OutreachTargetStatus::PUBLISHED, 'published_at' => now(), 'published_by' => $owner->id]);

        $this->actingAs($owner)
            ->post(route('pet.outreach.targets.status', [$pet, $target]), [
                'status' => OutreachTargetStatus::PENDING->value,
            ])
            ->assertRedirect();

        $target->refresh();

        $this->assertSame(OutreachTargetStatus::PENDING, $target->status);
        $this->assertNull($target->published_at);
        $this->assertNull($target->published_by);
    }

    public function test_the_signed_link_lets_the_family_track_without_an_account(): void
    {
        $this->groupCoveringObelisco();
        $pet = $this->caseAtObelisco();
        $plan = app(BuildOutreachPlan::class)->handle($pet, $this->moderator());
        $target = $plan->targets->firstOrFail();

        $this->get(route('pet.outreach.show', $pet))->assertForbidden();

        $this->get($plan->signedUrl())->assertOk();

        $this->post(route('pet.outreach.targets.status', [$pet, $target]), [
            'status' => OutreachTargetStatus::PUBLISHED->value,
        ])->assertRedirect();

        $this->assertTrue($target->fresh()->isPublished());
    }

    public function test_a_stranger_cannot_curate_the_plan(): void
    {
        $this->groupCoveringObelisco();
        $pet = $this->caseAtObelisco();
        $plan = app(BuildOutreachPlan::class)->handle($pet, $this->moderator());
        $target = $plan->targets->firstOrFail();

        $this->actingAs(User::factory()->create())
            ->post(route('pet.outreach.attach', $pet), ['social_group_id' => SocialGroup::factory()->create()->id])
            ->assertForbidden();

        $this->actingAs(User::factory()->create())
            ->delete(route('pet.outreach.targets.destroy', [$pet, $target]))
            ->assertForbidden();
    }

    public function test_sending_the_plan_emails_the_case_contact(): void
    {
        Mail::fake();

        $this->groupCoveringObelisco();
        $pet = $this->caseAtObelisco();
        $plan = app(BuildOutreachPlan::class)->handle($pet, $this->moderator());

        $this->actingAs($this->moderator())
            ->post(route('pet.outreach.notify', $pet))
            ->assertRedirect()
            ->assertSessionHas('success');

        Mail::assertSent(OutreachPlanEmail::class, fn (OutreachPlanEmail $mail): bool => $mail->hasTo('familia@example.com'));

        $plan->refresh();

        $this->assertSame('familia@example.com', $plan->notified_email);
        $this->assertNotNull($plan->notified_at);
    }

    public function test_the_admin_index_lists_the_plans(): void
    {
        $this->groupCoveringObelisco();
        $pet = $this->caseAtObelisco();
        app(BuildOutreachPlan::class)->handle($pet, $this->moderator());

        $this->actingAs($this->moderator())
            ->get(route('admin.outreach.index'))
            ->assertOk()
            ->assertSee("MMN {$pet->id}");
    }

    public function test_a_moderator_sees_the_curation_controls_on_the_plan_page(): void
    {
        $group = $this->groupCoveringObelisco();
        $pet = $this->caseAtObelisco();
        app(BuildOutreachPlan::class)->handle($pet, $this->moderator());

        $this->actingAs($this->moderator())
            ->get(route('pet.outreach.show', $pet))
            ->assertOk()
            ->assertSee($group->name)
            ->assertSee('Enviar la lista por email');
    }

    public function test_an_empty_plan_is_not_emailed(): void
    {
        Mail::fake();

        $pet = $this->caseAtObelisco();
        app(BuildOutreachPlan::class)->handle($pet, $this->moderator());

        $this->actingAs($this->moderator())
            ->post(route('pet.outreach.notify', $pet))
            ->assertRedirect()
            ->assertSessionHas('error');

        Mail::assertNothingSent();
    }

    public function test_the_plan_page_reminds_to_include_the_mmn_in_every_post(): void
    {
        $this->groupCoveringObelisco();
        $owner = User::factory()->create();
        $pet = $this->caseAtObelisco($owner);
        app(BuildOutreachPlan::class)->handle($pet, $this->moderator());

        $this->actingAs($owner)
            ->get(route('pet.outreach.show', $pet))
            ->assertOk()
            ->assertSee('Importante: sumá el número MMN a cada publicación')
            ->assertSee("MMN {$pet->id}")
            ->assertSee(route('pet.profile', $pet));
    }

    public function test_the_email_reminds_to_include_the_mmn_in_every_post(): void
    {
        $this->groupCoveringObelisco();
        $pet = $this->caseAtObelisco();
        $plan = app(BuildOutreachPlan::class)->handle($pet, $this->moderator());

        $body = (new OutreachPlanEmail($plan, 'familia@example.com', 'Familia'))->render();

        $this->assertStringContainsString('Importante: sumá el número MMN a cada publicación', $body);
        $this->assertStringContainsString("MMN {$pet->id}", $body);
        $this->assertStringContainsString(route('pet.profile', $pet), $body);
    }
}
