<?php

namespace Tests\Feature\Admin;

use App\Enums\BannedIdentifierType;
use App\Http\Controllers\Admin\BannedIdentifiersController;
use App\Models\BannedIdentifier;
use App\Models\User;
use App\Services\Bans\BanList;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(BannedIdentifiersController::class)]
class BannedIdentifiersAdminTest extends TestCase
{
    use DatabaseTransactions;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::firstOrCreate(['name' => 'view dashboard']);
        Permission::firstOrCreate(['name' => 'ban users']);

        $this->admin = User::factory()->create();
        $this->admin->givePermissionTo(['view dashboard', 'ban users']);
    }

    public function test_the_list_shows_masked_entries_only(): void
    {
        app(BanList::class)->add(BannedIdentifierType::Email, 'secret.person@example.com', 'Spam');

        $this->actingAs($this->admin)
            ->get(route('admin.banned-identifiers.index'))
            ->assertOk()
            ->assertSee('s***@example.com')
            ->assertDontSee('secret.person@example.com');
    }

    public function test_an_admin_can_ban_an_email_that_never_registered_and_lift_it(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.banned-identifiers.store'), ['type' => 'email', 'value' => 'Never.Here@gmail.com', 'reason' => 'Conocido por estafas'])
            ->assertRedirect(route('admin.banned-identifiers.index'));

        $entry = BannedIdentifier::query()->sole();
        $this->assertSame($this->admin->id, $entry->added_by);
        $this->assertTrue(app(BanList::class)->blocks(BannedIdentifierType::Email, 'neverhere@gmail.com'));

        $this->actingAs($this->admin)
            ->delete(route('admin.banned-identifiers.destroy', $entry))
            ->assertRedirect(route('admin.banned-identifiers.index'));

        $this->assertModelMissing($entry);
    }

    public function test_input_is_validated(): void
    {
        $this->actingAs($this->admin)
            ->post(route('admin.banned-identifiers.store'), ['type' => 'email', 'value' => 'not-an-email', 'reason' => ''])
            ->assertSessionHasErrors(['value', 'reason']);

        $this->actingAs($this->admin)
            ->post(route('admin.banned-identifiers.store'), ['type' => 'twitter', 'value' => 'x', 'reason' => 'r'])
            ->assertSessionHasErrors('type');

        $this->assertDatabaseCount('banned_identifiers', 0);
    }

    public function test_accounts_without_the_permission_are_kept_out(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo('view dashboard');

        $this->actingAs($user)->get(route('admin.banned-identifiers.index'))->assertForbidden();
        $this->actingAs($user)->post(route('admin.banned-identifiers.store'), ['type' => 'email', 'value' => 'a@b.com', 'reason' => 'r'])->assertForbidden();
    }
}
