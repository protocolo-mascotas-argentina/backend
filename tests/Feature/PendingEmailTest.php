<?php

namespace Tests\Feature;

use App\Mail\PendingEmail;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(PendingEmail::class)]
class PendingEmailTest extends TestCase
{
    use DatabaseTransactions;

    public function test_it_greets_the_user_and_speaks_for_the_team_not_a_person(): void
    {
        $user = User::factory()->create(['name' => 'Rosa']);

        $html = (new PendingEmail($user))->render();

        $this->assertStringContainsString('Hola Rosa', $html);
        $this->assertStringContainsString('Te escribo desde el equipo de Misión Mascota', $html);
        $this->assertStringNotContainsString('Soy Ariel', $html);
    }
}
