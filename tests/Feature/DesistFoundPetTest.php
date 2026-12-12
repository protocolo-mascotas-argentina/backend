<?php

namespace Tests\Feature;

use App\Events\PostDesisted;
use App\Http\Controllers\DesistedPostController;
use App\Models\FoundPet;
use App\Models\Pet;
use App\Models\SeenPet;
use App\Models\User;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(DesistedPostController::class)]
class DesistFoundPetTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-07-08 12:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_owner_can_desist_a_found_pet_post(): void
    {
        Event::fake([PostDesisted::class]);

        $user = User::factory()->create();
        $foundPet = FoundPet::factory()->create([
            'user_id' => $user->id,
            'status' => PostStatus::ACTIVE->value,
            'last_heartbeat_at' => now()->subDays(20),
        ]);

        $this->actingAs($user)
            ->post(route('pet.desisted.execute', $foundPet->petable), [
                'desisted_body' => 'Ya no corresponde seguir buscando a su familia.',
            ])
            ->assertOk();

        $foundPet->refresh();

        $this->assertSame(PostStatus::DESISTED->value, $foundPet->status);
        $this->assertTrue(now()->equalTo($foundPet->last_heartbeat_at));

        Event::assertDispatched(PostDesisted::class, function (PostDesisted $event) use ($foundPet): bool {
            return $event->post->is($foundPet);
        });
    }

    public function test_desisting_a_found_pet_requires_a_reason(): void
    {
        $user = User::factory()->create();
        $foundPet = FoundPet::factory()->create([
            'user_id' => $user->id,
            'status' => PostStatus::ACTIVE->value,
        ]);

        $this->actingAs($user)
            ->post(route('pet.desisted.execute', $foundPet->petable), ['desisted_body' => ''])
            ->assertStatus(400);

        $this->assertSame(PostStatus::ACTIVE->value, $foundPet->fresh()->status);
    }

    public function test_already_desisted_found_pet_is_rejected(): void
    {
        $user = User::factory()->create();
        $foundPet = FoundPet::factory()->create([
            'user_id' => $user->id,
            'status' => PostStatus::DESISTED->value,
        ]);

        $this->actingAs($user)
            ->post(route('pet.desisted.execute', $foundPet->petable), [
                'desisted_body' => 'Otra vez.',
            ])
            ->assertStatus(400);
    }

    public function test_seen_pet_post_cannot_be_desisted(): void
    {
        $user = User::factory()->create();
        $seenPet = SeenPet::factory()->create([
            'user_id' => $user->id,
            'status' => PostStatus::ACTIVE->value,
        ]);

        $this->actingAs($user)
            ->post(route('pet.desisted.execute', $seenPet->petable), [
                'desisted_body' => 'No aplica.',
            ])
            ->assertStatus(400);

        $this->assertSame(PostStatus::ACTIVE->value, $seenPet->fresh()->status);
    }

    public function test_found_pet_owner_sees_the_dar_de_baja_tool(): void
    {
        $user = User::factory()->create();
        $pet = Pet::factory()->create(['name' => 'Toby']);
        FoundPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'user_id' => $user->id,
            'status' => PostStatus::ACTIVE->value,
        ]);

        $this->actingAs($user)
            ->get(route('pet.profile', $pet->refresh()))
            ->assertOk()
            ->assertSee('Zona de riesgo')
            ->assertSee('Dar de baja la publicación')
            ->assertDontSee('Desistir búsqueda');
    }

    public function test_desisted_found_pet_profile_shows_the_dado_de_baja_alert(): void
    {
        $user = User::factory()->create();
        $pet = Pet::factory()->create(['name' => 'Toby']);
        FoundPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'user_id' => $user->id,
            'status' => PostStatus::DESISTED->value,
        ]);

        $this->actingAs($user)
            ->get(route('pet.profile', $pet->refresh()))
            ->assertOk()
            ->assertSee('Publicación Dada de Baja')
            ->assertDontSee('Búsqueda Finalizada');
    }
}
