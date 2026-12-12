<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\AdminPetInstructionsController;
use App\Models\PetInstructionItem;
use App\Models\PetInstructionSet;
use App\Models\User;
use App\Utils\Enums\PostType;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(AdminPetInstructionsController::class)]
class AdminPetInstructionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_screen_is_closed_to_users_without_the_system_permission(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(route('admin.pet-instructions.index'))->assertForbidden();
    }

    public function test_an_operator_sees_every_set(): void
    {
        $set = PetInstructionSet::factory()->forFound(Species::CAT)->create(['headline' => 'Antes de publicar']);
        PetInstructionItem::factory()->for($set, 'set')->create();

        $response = $this->actingAs($this->operator())->get(route('admin.pet-instructions.index'));

        $response->assertOk();
        $response->assertSee('Encontrados · Felinos');
        $response->assertSee('Antes de publicar');
    }

    public function test_the_create_screen_renders(): void
    {
        $response = $this->actingAs($this->operator())->get(route('admin.pet-instructions.create'));

        $response->assertOk();
        $response->assertSee('Tipo de publicación');
    }

    public function test_the_edit_screen_renders_the_indications(): void
    {
        $set = PetInstructionSet::factory()->forLost(Species::CAT)->create();
        PetInstructionItem::factory()->for($set, 'set')->create(['title' => 'Buscá de noche']);

        $response = $this->actingAs($this->operator())->get(route('admin.pet-instructions.edit', $set));

        $response->assertOk();
        $response->assertSee('Buscá de noche');
        $response->assertSee('Subir la revisión al guardar');
    }

    public function test_an_operator_creates_a_set(): void
    {
        $response = $this->actingAs($this->operator())->post(route('admin.pet-instructions.store'), [
            'post_type' => PostType::LOST->value,
            'species' => Species::DOG->value,
            'headline' => 'Antes de publicar la búsqueda',
            'acceptance_label' => 'Leí y entiendo.',
            'enabled' => '1',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('pet_instruction_sets', [
            'post_type' => 'lost',
            'species' => 'D',
            'headline' => 'Antes de publicar la búsqueda',
            'revision' => 1,
        ]);
    }

    public function test_a_duplicate_combination_is_rejected(): void
    {
        PetInstructionSet::factory()->forLost(Species::DOG)->create();

        $response = $this->actingAs($this->operator())->post(route('admin.pet-instructions.store'), [
            'post_type' => PostType::LOST->value,
            'species' => Species::DOG->value,
            'headline' => 'Otro instructivo',
            'acceptance_label' => 'Leí y entiendo.',
        ]);

        $response->assertSessionHasErrors('species');
        $this->assertDatabaseCount('pet_instruction_sets', 1);
    }

    public function test_saving_rewrites_the_indications_in_the_order_given(): void
    {
        $set = PetInstructionSet::factory()->forLost(Species::DOG)->create();
        $keep = PetInstructionItem::factory()->for($set, 'set')->create(['title' => 'Vieja', 'position' => 1]);
        $drop = PetInstructionItem::factory()->for($set, 'set')->create(['title' => 'A borrar', 'position' => 2]);

        $response = $this->actingAs($this->operator())->put(route('admin.pet-instructions.update', $set), [
            'headline' => 'Antes de publicar',
            'acceptance_label' => 'Leí y entiendo.',
            'enabled' => '1',
            'items' => [
                (string) $keep->id => ['id' => $keep->id, 'icon' => 'camera', 'title' => 'Editada', 'body' => 'Texto nuevo', 'position' => 2],
                (string) $drop->id => ['id' => $drop->id, 'icon' => '', 'title' => '', 'body' => '', 'position' => 3],
                'new-1' => ['id' => '', 'icon' => 'map', 'title' => 'Nueva', 'body' => 'Otro texto', 'position' => 1],
            ],
        ]);

        $response->assertRedirect(route('admin.pet-instructions.edit', $set));

        $this->assertSame(['Nueva', 'Editada'], $set->items()->orderBy('position')->pluck('title')->all());
        $this->assertDatabaseMissing('pet_instruction_items', ['id' => $drop->id]);
        $this->assertDatabaseHas('pet_instruction_items', ['id' => $keep->id, 'title' => 'Editada', 'position' => 2]);
    }

    public function test_saving_leaves_the_revision_alone_by_default(): void
    {
        $set = PetInstructionSet::factory()->forLost(Species::DOG)->create(['revision' => 3]);

        $this->actingAs($this->operator())->put(route('admin.pet-instructions.update', $set), [
            'headline' => 'Antes de publicar',
            'acceptance_label' => 'Leí y entiendo.',
        ]);

        $this->assertSame(3, $set->fresh()->revision);
    }

    public function test_an_operator_can_send_everyone_back_to_read_it(): void
    {
        $set = PetInstructionSet::factory()->forLost(Species::DOG)->create(['revision' => 3]);

        $this->actingAs($this->operator())->put(route('admin.pet-instructions.update', $set), [
            'headline' => 'Antes de publicar',
            'acceptance_label' => 'Leí y entiendo.',
            'bump_revision' => '1',
        ]);

        $this->assertSame(4, $set->fresh()->revision);
    }

    public function test_deleting_a_set_takes_its_indications_with_it(): void
    {
        $set = PetInstructionSet::factory()->forFound(Species::DOG)->create();
        $item = PetInstructionItem::factory()->for($set, 'set')->create();

        $this->actingAs($this->operator())
            ->delete(route('admin.pet-instructions.destroy', $set))
            ->assertRedirect(route('admin.pet-instructions.index'));

        $this->assertDatabaseMissing('pet_instruction_sets', ['id' => $set->id]);
        $this->assertDatabaseMissing('pet_instruction_items', ['id' => $item->id]);
    }

    public function test_an_indication_cannot_be_saved_with_an_emoji(): void
    {
        $set = PetInstructionSet::factory()->forLost(Species::DOG)->create();

        $response = $this->actingAs($this->operator())->put(route('admin.pet-instructions.update', $set), [
            'headline' => 'Antes de publicar',
            'acceptance_label' => 'Leí y entiendo.',
            'items' => [
                'new-1' => ['id' => '', 'icon' => '📍', 'title' => 'Nueva', 'body' => 'Otro texto', 'position' => 1],
            ],
        ]);

        $response->assertSessionHasErrors('items.new-1.icon');
        $this->assertSame(0, $set->items()->count());
    }

    private function operator(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        Permission::findOrCreate('system');
        $user->givePermissionTo('system');

        return $user;
    }
}
