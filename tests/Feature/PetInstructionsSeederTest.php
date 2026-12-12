<?php

namespace Tests\Feature;

use App\Models\PetInstructionItem;
use App\Models\PetInstructionSet;
use App\Utils\Enums\PostType;
use App\Utils\Enums\Species;
use Database\Seeders\PetInstructionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(PetInstructionsSeeder::class)]
class PetInstructionsSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_running_it_twice_leaves_the_same_decks(): void
    {
        $this->seed(PetInstructionsSeeder::class);

        $sets = PetInstructionSet::count();
        $cards = PetInstructionItem::count();
        $titles = PetInstructionItem::orderBy('pet_instruction_set_id')->orderBy('position')->pluck('title');

        $this->assertSame(4, $sets);
        $this->assertGreaterThan(0, $cards);

        $this->seed(PetInstructionsSeeder::class);

        $this->assertSame($sets, PetInstructionSet::count());
        $this->assertSame($cards, PetInstructionItem::count());
        $this->assertEquals(
            $titles->all(),
            PetInstructionItem::orderBy('pet_instruction_set_id')->orderBy('position')->pluck('title')->all()
        );
    }

    public function test_it_restores_copy_that_drifted(): void
    {
        $this->seed(PetInstructionsSeeder::class);

        $set = PetInstructionSet::where('post_type', PostType::LOST->value)
            ->where('species', Species::DOG->value)
            ->firstOrFail();

        $firstBody = $set->items()->where('position', 1)->value('body');
        $count = $set->items()->count();

        $set->items()->where('position', 1)->update(['body' => 'Texto viejo que ya no queremos.']);
        // `items()` orders by position, so a descending order has to replace
        // that one rather than be appended to it.
        $set->items()->reorder('position', 'desc')->first()->delete();
        $set->update(['headline' => 'Encabezado viejo']);

        $this->seed(PetInstructionsSeeder::class);

        $this->assertSame($firstBody, $set->items()->where('position', 1)->value('body'));
        $this->assertSame('Reglas de oro para publicar', $set->fresh()->headline);
        $this->assertSame($count, $set->items()->count());
    }

    /**
     * A re-seed must not undo the two calls that belong to the operator: a set
     * switched off, and a revision bumped to ask everyone to read it again.
     */
    public function test_it_leaves_the_revision_and_the_switch_alone(): void
    {
        $this->seed(PetInstructionsSeeder::class);

        $set = PetInstructionSet::where('post_type', PostType::FOUND->value)
            ->where('species', Species::CAT->value)
            ->firstOrFail();

        $set->update(['revision' => 5, 'enabled' => false]);

        $this->seed(PetInstructionsSeeder::class);

        $set->refresh();
        $this->assertSame(5, $set->revision);
        $this->assertFalse($set->enabled);
    }

    public function test_it_clears_cards_the_deck_no_longer_holds(): void
    {
        $this->seed(PetInstructionsSeeder::class);

        $set = PetInstructionSet::where('post_type', PostType::LOST->value)
            ->where('species', Species::CAT->value)
            ->firstOrFail();

        $expected = $set->items()->count();

        PetInstructionItem::factory()->for($set, 'set')->create([
            'title' => 'Sobrante de una corrida anterior',
            'position' => $expected + 3,
        ]);

        $this->seed(PetInstructionsSeeder::class);

        $this->assertSame($expected, $set->items()->count());
        $this->assertDatabaseMissing('pet_instruction_items', ['title' => 'Sobrante de una corrida anterior']);
    }

    public function test_every_card_carries_a_known_svg_icon(): void
    {
        $this->seed(PetInstructionsSeeder::class);

        $icons = PetInstructionItem::pluck('icon')->unique();

        $this->assertNotEmpty($icons);
        $this->assertEmpty($icons->diff(array_keys(PetInstructionItem::ICONS)));
    }
}
