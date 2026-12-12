<?php

namespace Tests\Feature;

use App\Http\Controllers\PetTagsController;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Utils\Enums\TagFacet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Spatie\Tags\Tag;
use Tests\TestCase;

#[CoversClass(PetTagsController::class)]
class PetTagsControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::findOrCreate('update pet tags');
    }

    public function test_a_guest_cannot_change_tags(): void
    {
        $pet = Pet::factory()->create();

        $this->postJson(route('pet.tags.update', $pet), ['tags' => ['perdido']])
            ->assertUnauthorized();
    }

    public function test_a_user_without_the_permission_cannot_change_tags(): void
    {
        $pet = Pet::factory()->create();
        $pet->syncTags(['original']);

        $this->actingAs(User::factory()->create())
            ->postJson(route('pet.tags.update', $pet), ['tags' => ['original']])
            ->assertForbidden();

        $this->assertSame(['original'], $pet->fresh()->tags->pluck('name')->all());
    }

    public function test_a_tagger_replaces_the_tags(): void
    {
        $pet = Pet::factory()->create();
        $pet->syncTags(['vieja']);
        Tag::findOrCreate('cachorro');
        Tag::findOrCreate('manso');

        $this->actingAs($this->tagger())
            ->postJson(route('pet.tags.update', $pet), ['tags' => ['cachorro', 'manso']])
            ->assertOk()
            ->assertJson([
                'message' => 'Etiquetas guardadas',
                'tags' => ['cachorro', 'manso'],
            ]);

        $this->assertSame(['cachorro', 'manso'], $pet->fresh()->tags->pluck('name')->all());
    }

    public function test_a_faceted_tag_is_applied_without_being_duplicated(): void
    {
        $pet = Pet::factory()->create();
        $mark = Tag::findOrCreate('barbilla-blanca', TagFacet::Marca->value);

        $this->actingAs($this->tagger())
            ->postJson(route('pet.tags.update', $pet), ['tags' => ['barbilla-blanca']])
            ->assertOk();

        $this->assertSame([$mark->id], $pet->fresh()->tags->pluck('id')->all());
        $this->assertSame(1, Tag::query()->count());
    }

    public function test_an_empty_list_clears_every_tag(): void
    {
        $pet = Pet::factory()->create();
        $pet->syncTags(['cachorro']);

        $this->actingAs($this->tagger())
            ->postJson(route('pet.tags.update', $pet), ['tags' => []])
            ->assertOk()
            ->assertJson(['tags' => []]);

        $this->assertSame([], $pet->fresh()->tags->pluck('name')->all());
    }

    public function test_a_submission_is_matched_to_the_stored_spelling(): void
    {
        $pet = Pet::factory()->create();
        Tag::findOrCreate('Cachorro');
        Tag::findOrCreate('Manso');

        $this->actingAs($this->tagger())
            ->postJson(route('pet.tags.update', $pet), ['tags' => ['  cachorro ', 'CACHORRO', '', 'manso']])
            ->assertOk()
            ->assertJson(['tags' => ['Cachorro', 'Manso']]);

        $this->assertSame(['Cachorro', 'Manso'], $pet->fresh()->tags->pluck('name')->all());
    }

    public function test_a_tag_that_does_not_exist_yet_is_rejected(): void
    {
        $pet = Pet::factory()->create();
        Tag::findOrCreate('cachorro');

        $this->actingAs($this->tagger())
            ->postJson(route('pet.tags.update', $pet), ['tags' => ['cachorro', 'inventada']])
            ->assertJsonValidationErrors('tags.1');

        $this->assertSame([], $pet->fresh()->tags->pluck('name')->all());
        $this->assertNull(Tag::findFromString('inventada'));
    }

    public function test_too_many_tags_are_rejected(): void
    {
        $pet = Pet::factory()->create();

        $names = array_map(fn (int $i): string => "tag-{$i}", range(1, 21));

        foreach ($names as $name) {
            Tag::findOrCreate($name);
        }

        $this->actingAs($this->tagger())
            ->postJson(route('pet.tags.update', $pet), ['tags' => $names])
            ->assertJsonValidationErrors('tags');

        $this->assertSame([], $pet->fresh()->tags->pluck('name')->all());
    }

    public function test_the_change_is_recorded_in_the_activity_log(): void
    {
        $pet = Pet::factory()->create();
        Tag::findOrCreate('cachorro');
        $tagger = $this->tagger();

        $this->actingAs($tagger)
            ->postJson(route('pet.tags.update', $pet), ['tags' => ['cachorro']])
            ->assertOk();

        $this->assertDatabaseHas('activity_log', [
            'subject_type' => Pet::class,
            'subject_id' => $pet->id,
            'causer_id' => $tagger->id,
            'description' => 'actualizó las etiquetas de la mascota',
        ]);
    }

    public function test_the_profile_offers_the_editor_only_to_taggers(): void
    {
        // A post still pending payment renders the checkout screen instead.
        $lostPet = LostPet::factory()->create([]);
        $pet = $lostPet->petable;
        $pet->syncTags(['cachorro']);

        $this->actingAs(User::factory()->create())
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertViewHas('canEditTags', false)
            ->assertViewHas('tagSuggestions', [])
            ->assertDontSee('Editar etiquetas');

        $this->actingAs($this->tagger())
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertViewHas('canEditTags', true)
            ->assertViewHas('tagSuggestions', ['cachorro'])
            ->assertSee('Editar etiquetas');
    }

    private function tagger(): User
    {
        $user = User::factory()->create();
        $user->givePermissionTo('update pet tags');

        return $user;
    }
}
