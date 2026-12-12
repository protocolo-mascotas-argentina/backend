<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\ReunitedManagementController;
use App\Models\FormSubmission;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\ReunitedPet;
use App\Models\User;
use App\Utils\Enums\FormType;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(ReunitedManagementController::class)]
class AdminReunitedManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_moderator_sees_the_pending_reunion_reports(): void
    {
        $submission = $this->pendingSubmission($this->lostCase());

        $this->actingAs($this->moderator())
            ->get(route('admin.reunited.index'))
            ->assertOk()
            ->assertSee('Firulais')
            ->assertSee($submission->event_id)
            ->assertSee('Aceptar reencuentro');
    }

    public function test_accepting_a_report_closes_the_post_and_answers_json(): void
    {
        $lostPet = $this->lostCase();
        $submission = $this->pendingSubmission($lostPet);

        $this->actingAs($this->moderator())
            ->postJson(route('admin.reunited.process', $submission))
            ->assertOk()
            ->assertJson(['success' => true]);

        $reunitedPet = ReunitedPet::where('token', $submission->event_id)->firstOrFail();

        $this->assertSame($reunitedPet->id, $submission->refresh()->reportable_id);
        $this->assertSame(PostStatus::REUNITED->value, $lostPet->refresh()->status);
    }

    public function test_accepting_keeps_the_original_submitter_as_owner(): void
    {
        $owner = User::factory()->create();
        $submission = $this->pendingSubmission($this->lostCase(), ['user_id' => $owner->id]);

        $this->actingAs($this->moderator())
            ->postJson(route('admin.reunited.process', $submission))
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertSame($owner->id, $submission->refresh()->user_id);
    }

    public function test_a_report_without_a_story_is_rejected(): void
    {
        $submission = $this->pendingSubmission($this->lostCase(), payloadOverrides: ['story' => '   ']);

        $this->actingAs($this->moderator())
            ->postJson(route('admin.reunited.process', $submission))
            ->assertStatus(422)
            ->assertJson(['success' => false, 'msg' => 'Falta el relato de reencuentro']);

        $this->assertNull($submission->refresh()->reportable_id);
    }

    public function test_a_report_cannot_be_accepted_twice(): void
    {
        $submission = $this->pendingSubmission($this->lostCase());
        $moderator = $this->moderator();

        $this->actingAs($moderator)
            ->postJson(route('admin.reunited.process', $submission))
            ->assertOk();

        $this->actingAs($moderator)
            ->postJson(route('admin.reunited.process', $submission))
            ->assertStatus(422)
            ->assertJson(['success' => false, 'msg' => 'Ya fue procesado']);
    }

    public function test_a_user_without_the_permission_cannot_accept(): void
    {
        $submission = $this->pendingSubmission($this->lostCase());

        $user = User::factory()->create(['email_verified_at' => now()]);
        Permission::findOrCreate('view reunited');
        $user->givePermissionTo('view reunited');

        $this->actingAs($user)
            ->postJson(route('admin.reunited.process', $submission))
            ->assertForbidden();

        $this->assertNull($submission->refresh()->reportable_id);
    }

    private function moderator(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        Permission::findOrCreate('view reunited');
        Permission::findOrCreate('accept reunited');
        $user->givePermissionTo(['view reunited', 'accept reunited']);

        return $user;
    }

    private function lostCase(): LostPet
    {
        $pet = Pet::factory()->create(['species' => Species::DOG->value, 'name' => 'Firulais']);

        return LostPet::factory()->create([
            'token' => date('Ymd').'-LD-'.Str::random(20),
            'status' => PostStatus::ACTIVE->value,
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
        ]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  array<string, mixed>  $payloadOverrides
     */
    private function pendingSubmission(LostPet $lostPet, array $attributes = [], array $payloadOverrides = []): FormSubmission
    {
        return FormSubmission::create(array_merge([
            'user_id' => null,
            'type' => FormType::REUNITED_PET->value,
            'form_id' => 'reunited-pet-v1',
            'event_id' => date('Ymd').'-RP-'.Str::random(20),
            'payload' => json_encode(array_merge([
                'pet_species' => Species::DOG->value,
                'pet_name' => 'Firulais',
                'pet_gender' => 'male',
                'lost_token' => $lostPet->token,
                'contact_name' => 'Marta',
                'contact_phone' => '1122334455',
                'day' => now()->day,
                'month' => now()->month,
                'year' => now()->year,
                'story' => 'Volvió a casa',
            ], $payloadOverrides)),
            'ip_address' => '127.0.0.1',
            'user_agent' => 'phpunit',
        ], $attributes));
    }
}
