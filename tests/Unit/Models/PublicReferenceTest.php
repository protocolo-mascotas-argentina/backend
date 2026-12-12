<?php

namespace Tests\Unit\Models;

use App\Models\MatchCase;
use App\Models\Pet;
use App\Models\PetComparison;
use App\Models\PetSightseeing;
use App\Traits\HasPublicReference;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(HasPublicReference::class)]
class PublicReferenceTest extends TestCase
{
    public function test_each_model_carries_its_own_prefix(): void
    {
        $this->assertSame('MMN 4821', (new Pet)->forceFill(['id' => 4821])->reference());
        $this->assertSame('MMS 1930', (new PetComparison)->forceFill(['id' => 1930])->reference());
        $this->assertSame('MMA 812', (new PetSightseeing)->forceFill(['id' => 812])->reference());
        $this->assertSame('MMC 217', (new MatchCase)->forceFill(['id' => 217])->reference());
    }

    public function test_the_compact_form_drops_the_separator(): void
    {
        $this->assertSame('MMC217', (new MatchCase)->forceFill(['id' => 217])->referenceCompact());
    }

    public function test_a_reference_is_read_back_however_it_was_typed(): void
    {
        foreach (['MMC 217', 'mmc-217', 'MMC217', 'MMC #217', '  217 '] as $input) {
            $this->assertSame(217, MatchCase::parseReference($input), "Con la entrada “{$input}”.");
        }
    }

    public function test_something_that_is_not_a_reference_reads_back_as_nothing(): void
    {
        foreach (['', null, 'Firulais', 'MMC', 'MMC 21 7', '21a'] as $input) {
            $this->assertNull(MatchCase::parseReference($input));
        }
    }

    public function test_a_foreign_prefix_is_not_read_as_our_own(): void
    {
        $this->assertNull(MatchCase::parseReference('MMS 1930'));
        $this->assertSame(1930, PetComparison::parseReference('MMS 1930'));
    }

    public function test_the_two_comparison_queues_do_not_answer_for_each_other(): void
    {
        $this->assertNull(PetSightseeing::parseReference('MMS 1930'));
        $this->assertNull(PetComparison::parseReference('MMA 812'));
        $this->assertTrue(PetSightseeing::isReference('mma812'));
    }

    public function test_only_an_explicit_prefix_claims_the_reference(): void
    {
        $this->assertTrue(MatchCase::isReference('MMC 217'));
        $this->assertFalse(MatchCase::isReference('217'));
        $this->assertFalse(MatchCase::isReference('MMS 1930'));
        $this->assertTrue(Pet::isReference('mmn4821'));
    }
}
