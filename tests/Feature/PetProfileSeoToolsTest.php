<?php

namespace Tests\Feature;

use App\Http\Controllers\PetController;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(PetController::class)]
class PetProfileSeoToolsTest extends TestCase
{
    use DatabaseTransactions;

    private function userWithSeoPermission(): User
    {
        Permission::findOrCreate('generate post seo');

        $user = User::factory()->create();
        $user->givePermissionTo('generate post seo');

        return $user;
    }

    private function createLostPet(array $lostPetAttributes = []): Pet
    {
        $pet = Pet::factory()->create();

        LostPet::factory()->create(array_merge([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'status' => PostStatus::ACTIVE->value,
            'expires_at' => now()->addDays(10),
        ], $lostPetAttributes));

        return $pet->refresh();
    }

    public function test_generated_meta_text_is_shown_to_permitted_user(): void
    {
        $pet = $this->createLostPet([
            'seo_title' => 'Perro perdido en Palermo',
            'seo_description' => 'Buscamos a este perro en Palermo.',
            'seo_body' => "Descripción\nUn perro.",
            'seo_generated_at' => now(),
        ]);

        $response = $this->actingAs($this->userWithSeoPermission())
            ->get(route('pet.profile', $pet));

        $response->assertOk();
        $response->assertSee('Perro perdido en Palermo');
        $response->assertSee('Buscamos a este perro en Palermo.');
    }

    public function test_meta_text_is_hidden_when_not_generated(): void
    {
        $pet = $this->createLostPet(['seo_generated_at' => null]);

        $response = $this->actingAs($this->userWithSeoPermission())
            ->get(route('pet.profile', $pet));

        $response->assertOk();
        $response->assertSee('Todavía no se generó una descripción SEO.');
    }
}
