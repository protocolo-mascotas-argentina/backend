<?php

namespace Tests\Feature;

use App\Enums\BannedIdentifierType;
use App\Http\Controllers\Admin\UserBanController;
use App\Models\BannedIdentifier;
use App\Models\User;
use App\Services\Bans\BanList;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(BanList::class)]
#[CoversClass(UserBanController::class)]
class BanListTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * @return array<string, array{string, string}>
     */
    public static function emailVariants(): array
    {
        return [
            'case and spaces' => ['  Spam@Example.com ', 'spam@example.com'],
            'gmail dots' => ['s.p.a.m@gmail.com', 'spam@gmail.com'],
            'gmail plus tag' => ['spam+promo@gmail.com', 'spam@gmail.com'],
            'googlemail alias' => ['S.pam+x@googlemail.com', 'spam@gmail.com'],
            'plus tag on other domains' => ['spam+x@example.com', 'spam@example.com'],
            'dots kept on other domains' => ['s.pam@example.com', 's.pam@example.com'],
        ];
    }

    #[DataProvider('emailVariants')]
    public function test_emails_are_normalized_before_hashing(string $input, string $expected): void
    {
        $this->assertSame($expected, BanList::normalizeEmail($input));
        $this->assertSame(BanList::hash(BannedIdentifierType::Email, $expected), BanList::hash(BannedIdentifierType::Email, $input));
    }

    public function test_emails_are_masked_and_social_ids_kept(): void
    {
        $this->assertSame('s***@gmail.com', BanList::mask(BannedIdentifierType::Email, 'S.pam@gmail.com'));
        $this->assertSame('1234567890', BanList::mask(BannedIdentifierType::Google, '1234567890'));
    }

    public function test_banning_a_user_lists_every_identifier_once_and_never_the_raw_email(): void
    {
        $user = User::factory()->create(['email' => 'spam@gmail.com', 'google_id' => 'g-1', 'facebook_id' => null]);
        $banList = app(BanList::class);

        $banList->banUser($user, 'Spam');
        $banList->banUser($user, 'Spam');

        $this->assertSame(2, BannedIdentifier::query()->where('user_id', $user->id)->count());
        $this->assertDatabaseMissing('banned_identifiers', ['display' => 'spam@gmail.com']);
        $this->assertTrue($banList->blocks(BannedIdentifierType::Email, 's.pam+again@gmail.com'));
        $this->assertTrue($banList->blocks(BannedIdentifierType::Google, 'g-1'));
        $this->assertFalse($banList->blocks(BannedIdentifierType::Facebook, 'g-1'));
        $this->assertFalse($banList->blocks(BannedIdentifierType::Email, null));
    }

    public function test_lifting_a_ban_keeps_entries_added_by_hand(): void
    {
        $user = User::factory()->create(['email' => 'spam@example.com']);
        $banList = app(BanList::class);
        $banList->banUser($user, 'Spam');
        $banList->add(BannedIdentifierType::Email, 'other@example.com', 'A mano');

        $this->assertSame(1, $banList->liftUser($user));

        $this->assertFalse($banList->blocks(BannedIdentifierType::Email, 'spam@example.com'));
        $this->assertTrue($banList->blocks(BannedIdentifierType::Email, 'other@example.com'));
    }

    public function test_the_ban_button_adds_and_removes_entries(): void
    {
        Permission::firstOrCreate(['name' => 'ban users']);
        Permission::firstOrCreate(['name' => 'view dashboard']);
        $admin = User::factory()->create();
        $admin->givePermissionTo(['ban users', 'view dashboard']);
        $target = User::factory()->create(['email' => 'target@example.com', 'facebook_id' => 'fb-9']);

        $this->actingAs($admin)
            ->patch(route('admin.users.ban.update', $target), ['is_banned' => 1, 'ban_reason' => 'Perfil falso'])
            ->assertRedirect();

        $this->assertDatabaseHas('banned_identifiers', ['user_id' => $target->id, 'type' => 'email', 'reason' => 'Perfil falso', 'added_by' => $admin->id]);
        $this->assertDatabaseHas('banned_identifiers', ['user_id' => $target->id, 'type' => 'facebook', 'display' => 'fb-9']);

        $this->actingAs($admin)
            ->patch(route('admin.users.ban.update', $target), ['is_banned' => 0])
            ->assertRedirect();

        $this->assertDatabaseMissing('banned_identifiers', ['user_id' => $target->id]);
    }
}
