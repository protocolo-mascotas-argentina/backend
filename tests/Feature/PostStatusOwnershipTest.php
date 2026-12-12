<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\AdoptedPostController;
use App\Http\Controllers\Admin\RenewPostController;
use App\Http\Controllers\DeceasedPetController;
use App\Http\Controllers\DesistedPostController;
use App\Models\FoundPet;
use App\Models\User;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * These endpoints used to test `! $user->id === $post->user_id`, which is never
 * true, so any signed-in account could close or renew someone else's case.
 */
#[CoversClass(DesistedPostController::class)]
#[CoversClass(DeceasedPetController::class)]
#[CoversClass(AdoptedPostController::class)]
#[CoversClass(RenewPostController::class)]
class PostStatusOwnershipTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * @return array<string, array{0: string, 1: array<string, string>}>
     */
    public static function statusRoutes(): array
    {
        return [
            'desist' => ['pet.desisted.execute', ['desisted_body' => 'Ya no busco.']],
            'deceased' => ['pet.deceased.execute', ['deceased_body' => 'Falleció.']],
            'adopted' => ['pet.adopted.execute', ['adopted_body' => 'Fue adoptado.']],
            'renew' => ['pet.renew.execute', []],
        ];
    }

    /**
     * @param  array<string, string>  $payload
     */
    #[DataProvider('statusRoutes')]
    public function test_a_stranger_cannot_change_the_status_of_someone_elses_post(string $route, array $payload): void
    {
        $post = FoundPet::factory()->create([
            'user_id' => User::factory()->create()->id,
            'status' => PostStatus::ACTIVE->value,
        ]);

        $this->actingAs(User::factory()->create())
            ->post(route($route, $post->petable), $payload)
            ->assertForbidden();

        $this->assertSame(PostStatus::ACTIVE->value, $post->fresh()->status);
    }

    /**
     * @param  array<string, string>  $payload
     */
    #[DataProvider('statusRoutes')]
    public function test_nobody_can_change_the_status_of_a_post_without_an_account(string $route, array $payload): void
    {
        $post = FoundPet::factory()->create([
            'user_id' => null,
            'status' => PostStatus::ACTIVE->value,
        ]);

        $this->actingAs(User::factory()->create())
            ->post(route($route, $post->petable), $payload)
            ->assertForbidden();

        $this->assertSame(PostStatus::ACTIVE->value, $post->fresh()->status);
    }
}
