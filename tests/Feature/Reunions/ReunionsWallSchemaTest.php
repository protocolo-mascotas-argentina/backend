<?php

namespace Tests\Feature\Reunions;

use App\Enums\ReunionReactionKind;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\ReunionReaction;
use App\Models\ReunitedPet;
use App\Models\User;
use App\Traits\AppearsOnReunionsWall;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversTrait;
use Tests\TestCase;

#[CoversClass(ReunionReaction::class)]
#[CoversTrait(AppearsOnReunionsWall::class)]
class ReunionsWallSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_card_subject_can_be_hidden_from_the_wall(): void
    {
        foreach ([ReunitedPet::factory()->create(), LostPet::factory()->create(), FoundPet::factory()->create()] as $subject) {
            $this->assertFalse($subject->isHiddenFromReunionsWall());
            $this->assertSame(0, $subject->fresh()->reunions_wall_milestone);

            $subject->update(['reunions_wall_hidden_at' => now()]);

            $this->assertTrue($subject->fresh()->isHiddenFromReunionsWall());
        }
    }

    public function test_reactions_hang_off_any_card_subject(): void
    {
        $user = User::factory()->create();
        $reunited = ReunitedPet::factory()->create();
        $lost = LostPet::factory()->create();

        $reunited->reunionReactions()->create(['user_id' => $user->id, 'kind' => ReunionReactionKind::Heart]);
        $lost->reunionReactions()->create(['user_id' => $user->id, 'kind' => ReunionReactionKind::Paw]);

        $this->assertSame(ReunionReactionKind::Heart, $reunited->reunionReactions()->first()->kind);
        $this->assertTrue($lost->reunionReactions()->first()->reactable->is($lost));
    }

    public function test_a_user_reacts_once_per_kind_on_the_same_card(): void
    {
        $user = User::factory()->create();
        $reunited = ReunitedPet::factory()->create();

        $reunited->reunionReactions()->create(['user_id' => $user->id, 'kind' => ReunionReactionKind::Heart]);
        $reunited->reunionReactions()->create(['user_id' => $user->id, 'kind' => ReunionReactionKind::Party]);

        $this->expectException(QueryException::class);

        $reunited->reunionReactions()->create(['user_id' => $user->id, 'kind' => ReunionReactionKind::Heart]);
    }
}
