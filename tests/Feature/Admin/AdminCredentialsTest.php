<?php

namespace Tests\Feature\Admin;

use App\Http\Controllers\Admin\AdminCredentialsController;
use App\Models\FormSubmission;
use App\Models\Pet;
use App\Models\PetCredential;
use App\Models\PetCredentialRevision;
use App\Models\User;
use App\Utils\Enums\CredentialStatus;
use App\Utils\Enums\FormType;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(AdminCredentialsController::class)]
class AdminCredentialsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Permission::firstOrCreate(['name' => 'manage posts']);
    }

    private function operator(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->givePermissionTo('manage posts');

        return $user;
    }

    public function test_the_panel_is_closed_to_regular_accounts(): void
    {
        $this->actingAs(User::factory()->create(['email_verified_at' => now()]))
            ->get(route('admin.credentials.index'))
            ->assertForbidden();
    }

    public function test_the_index_lists_issued_credentials(): void
    {
        $credential = PetCredential::factory()->forPet(Pet::factory()->create())->create(['pet_name' => 'Rocco']);

        $this->actingAs($this->operator())
            ->get(route('admin.credentials.index'))
            ->assertOk()
            ->assertSee('Rocco')
            ->assertSee($credential->reference());
    }

    public function test_an_operator_corrects_identity_data_without_charge(): void
    {
        $credential = PetCredential::factory()->forPet(Pet::factory()->create())->create(['pet_name' => 'Roco']);

        $this->actingAs($this->operator())->post(
            route('admin.credentials.correct', $credential),
            [
                'pet_name' => 'Rocco',
                'reason' => 'Error de transcripción al prellenar desde la publicación',
            ]
        )->assertRedirect();

        $this->assertSame('Rocco', $credential->refresh()->pet_name);
        $this->assertSame(2, $credential->version);

        $revision = PetCredentialRevision::query()->firstOrFail();
        $this->assertTrue($revision->fee_waived);
        $this->assertStringContainsString('transcripción', (string) $revision->reason);
    }

    public function test_a_correction_without_a_reason_is_rejected(): void
    {
        $credential = PetCredential::factory()->forPet(Pet::factory()->create())->create();

        $this->actingAs($this->operator())
            ->post(route('admin.credentials.correct', $credential), ['pet_name' => 'Rocco'])
            ->assertSessionHasErrors('reason');
    }

    public function test_an_operator_can_revoke_a_credential(): void
    {
        $credential = PetCredential::factory()->forPet(Pet::factory()->create())->create();

        $this->actingAs($this->operator())->post(
            route('admin.credentials.status', $credential),
            ['status' => CredentialStatus::Revoked->value]
        )->assertRedirect();

        $this->assertSame(CredentialStatus::Revoked, $credential->refresh()->status);
    }

    public function test_community_pets_are_issued_by_hand_with_the_authorisation_on_record(): void
    {
        Queue::fake();

        $submission = FormSubmission::query()->create([
            'type' => FormType::CREDENTIAL_DOG->value,
            'form_id' => 'credential-D-v2',
            'event_id' => date('Ymd').'-CD-'.Str::random(20),
            'payload' => json_encode(['pet_name' => 'Comunitario']),
        ]);

        $this->actingAs($this->operator())->post(
            route('admin.credentials.issue-free', $submission),
            ['reason' => 'Autorizado por la coordinadora de rescates']
        )->assertRedirect();

        $this->assertStringContainsString(
            'IDM comunitario sin cargo',
            (string) $submission->fresh()->fromPayload('internal_notes')
        );
    }
}
