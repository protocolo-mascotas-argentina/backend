<?php

namespace Tests\Feature;

use App\Enums\PetPostAbility;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\SeenPet;
use App\Models\User;
use App\Policies\PetPostPolicy;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(PetPostPolicy::class)]
class PetPostPolicyTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * @return array<string, array{0: class-string<LostPet|FoundPet|SeenPet>}>
     */
    public static function postModels(): array
    {
        return [
            'lost' => [LostPet::class],
            'found' => [FoundPet::class],
            'seen' => [SeenPet::class],
        ];
    }

    #[DataProvider('postModels')]
    public function test_the_holder_owns_and_manages_the_post(string $model): void
    {
        $user = User::factory()->create();
        $post = $model::factory()->create(['user_id' => $user->id]);

        $this->assertTrue($user->can(PetPostAbility::Own, $post));
        $this->assertTrue($user->can(PetPostAbility::Manage, $post));
    }

    #[DataProvider('postModels')]
    public function test_a_stranger_neither_owns_nor_manages_the_post(string $model): void
    {
        $post = $model::factory()->create(['user_id' => User::factory()->create()->id]);
        $stranger = User::factory()->create();

        $this->assertFalse($stranger->can(PetPostAbility::Own, $post));
        $this->assertFalse($stranger->can(PetPostAbility::Manage, $post));
    }

    public function test_nobody_owns_a_post_without_an_account(): void
    {
        $post = LostPet::factory()->create(['user_id' => null]);
        $user = User::factory()->create();

        $this->assertFalse($user->can(PetPostAbility::Own, $post));
        $this->assertFalse($user->can(PetPostAbility::Manage, $post));
    }

    public function test_staff_permissions_do_not_make_anyone_a_manager(): void
    {
        $post = LostPet::factory()->create(['user_id' => User::factory()->create()->id]);
        Permission::findOrCreate('system');
        $admin = User::factory()->create();
        $admin->givePermissionTo('system');

        $this->assertFalse($admin->can(PetPostAbility::Manage, $post));
    }

    public function test_a_manager_cannot_support_their_own_post(): void
    {
        $user = User::factory()->create();
        $post = LostPet::factory()->create(['user_id' => $user->id, 'status' => PostStatus::ACTIVE->value]);

        $this->assertFalse($user->can(PetPostAbility::Support, $post));
        $this->assertTrue(User::factory()->create()->can(PetPostAbility::Support, $post));
    }
}
