<?php

namespace Tests\Feature;

use App\Actions\GeneratePostSeoDescription;
use App\Http\Controllers\Admin\GeneratePetSeoController;
use App\Models\Contact;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Mockery;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(GeneratePetSeoController::class)]
class GeneratePetSeoControllerTest extends TestCase
{
    use DatabaseTransactions;

    private function createLostPet(array $lostPetAttributes = []): Pet
    {
        $pet = Pet::factory()->create(['name' => 'SeoPet']);

        LostPet::factory()->create(array_merge([
            'contact_id' => Contact::factory(),
            'location_id' => Location::factory(),
            'petable_id' => $pet->id,
            'status' => PostStatus::ACTIVE->value,
            'seo_generated_at' => null,
        ], $lostPetAttributes));

        return $pet->refresh();
    }

    private function adminWithPermission(): User
    {
        Permission::findOrCreate('generate post seo');

        $admin = User::factory()->create();
        $admin->givePermissionTo('generate post seo');

        return $admin;
    }

    /**
     * @return array{seo_title: string, seo_description: string, seo_body: string, ai_used: bool}
     */
    private function fakeCopy(bool $aiUsed = true): array
    {
        return [
            'seo_title' => 'Perro perdido en Palermo',
            'seo_description' => 'Buscamos a SeoPet en Palermo.',
            'seo_body' => "Descripción\nUn perro.\nZona\nPalermo.",
            'ai_used' => $aiUsed,
        ];
    }

    private function fakeGenerator(array $copy): void
    {
        $generator = Mockery::mock(GeneratePostSeoDescription::class);
        $generator->shouldReceive('execute')->andReturn($copy);
        $this->instance(GeneratePostSeoDescription::class, $generator);
    }

    public function test_guest_is_forbidden(): void
    {
        $pet = $this->createLostPet();

        $this->postJson(route('pet.seo.generate', $pet))->assertForbidden();
    }

    public function test_user_without_permission_is_forbidden(): void
    {
        $pet = $this->createLostPet();

        $this->actingAs(User::factory()->create())
            ->postJson(route('pet.seo.generate', $pet))
            ->assertForbidden();
    }

    public function test_admin_generates_seo(): void
    {
        $pet = $this->createLostPet();
        $this->fakeGenerator($this->fakeCopy());

        $response = $this->actingAs($this->adminWithPermission())
            ->postJson(route('pet.seo.generate', $pet));

        $response->assertOk();
        $response->assertJson(['status' => 'success', 'seo_title' => 'Perro perdido en Palermo']);

        $this->assertNotNull($pet->lostPet->fresh()->seo_generated_at);
        $this->assertSame('Perro perdido en Palermo', $pet->lostPet->fresh()->seo_title);
    }

    public function test_reports_error_when_ai_unavailable(): void
    {
        $pet = $this->createLostPet();
        $this->fakeGenerator($this->fakeCopy(aiUsed: false));

        $response = $this->actingAs($this->adminWithPermission())
            ->postJson(route('pet.seo.generate', $pet));

        $response->assertStatus(422);
        $response->assertJson(['status' => 'error']);
        $this->assertNull($pet->lostPet->fresh()->seo_generated_at);
    }

    public function test_invalid_post_returns_error(): void
    {
        $pet = Pet::factory()->create();
        $this->fakeGenerator($this->fakeCopy());

        $response = $this->actingAs($this->adminWithPermission())
            ->postJson(route('pet.seo.generate', $pet));

        $response->assertStatus(422);
        $response->assertJson(['status' => 'error']);
    }
}
