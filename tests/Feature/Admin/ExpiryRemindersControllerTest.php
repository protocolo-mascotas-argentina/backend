<?php

namespace Tests\Feature\Admin;

use App\Http\Controllers\Admin\ExpiryRemindersController;
use App\Mail\LostPetExpiryReminder;
use App\Models\Contact;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\User;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(ExpiryRemindersController::class)]
class ExpiryRemindersControllerTest extends TestCase
{
    use DatabaseTransactions;

    protected User $adminUser;

    protected User $regularUser;

    protected Contact $contact;

    protected Location $location;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();

        // Create admin user with verified email and the permissions the panel needs
        $this->adminUser = User::factory()->create([
            'email' => 'admin@example.com',
            'name' => 'Admin User',
            'email_verified_at' => now(),
        ]);
        $this->adminUser->givePermissionTo(
            Permission::findOrCreate('view form submissions'),
            Permission::findOrCreate('manage posts'),
        );

        // Create regular user with email
        $this->regularUser = User::factory()->create([
            'email' => 'test@example.com',
            'name' => 'Test User',
        ]);

        // Create test contact
        $this->contact = Contact::factory()->create([
            'email' => 'contact@example.com',
        ]);

        // Create test location
        $this->location = Location::factory()->create();
    }

    public function test_api_sends_reminder_successfully(): void
    {
        $lostPet = $this->createExpiredLostPet(5);

        $response = $this->actingAs($this->adminUser)
            ->postJson("/admin/recordatorios-expiracion/{$lostPet->id}/enviar");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonStructure([
                'success',
                'message',
                'data' => ['sent_at'],
            ]);

        Mail::assertSent(LostPetExpiryReminder::class, function ($mail) {
            return $mail->hasTo($this->regularUser->email);
        });

        $lostPet->refresh();
        $this->assertNotNull($lostPet->expiry_reminder_sent_at);
    }

    public function test_api_sends_reminder_to_contact_email_when_user_has_no_email(): void
    {
        // Create contact with email
        $contactWithEmail = Contact::factory()->create([
            'email' => 'fallback@example.com',
        ]);

        // Create lost pet WITHOUT a user
        $lostPet = LostPet::factory()->create([
            'user_id' => null,
            'contact_id' => $contactWithEmail->id,
            'location_id' => $this->location->id,
            'status' => PostStatus::ACTIVE->value,
            'expires_at' => now()->subDays(5),
            'expiry_reminder_sent_at' => null,
            'token' => Str::random(32),
        ]);

        $response = $this->actingAs($this->adminUser)
            ->postJson("/admin/recordatorios-expiracion/{$lostPet->id}/enviar");

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ])
            ->assertJsonFragment([
                'message' => 'Recordatorio encolado para fallback@example.com',
            ]);

        Mail::assertSent(LostPetExpiryReminder::class, function ($mail) {
            return $mail->hasTo('fallback@example.com');
        });

        $lostPet->refresh();
        $this->assertNotNull($lostPet->expiry_reminder_sent_at);
    }

    public function test_api_returns_error_when_no_email_available(): void
    {
        // Create contact without email
        $contactWithoutEmail = Contact::factory()->create([
            'email' => null,
        ]);

        // Create lost pet WITHOUT a user and contact has no email
        $lostPet = LostPet::factory()->create([
            'user_id' => null,
            'contact_id' => $contactWithoutEmail->id,
            'location_id' => $this->location->id,
            'status' => PostStatus::ACTIVE->value,
            'expires_at' => now()->subDays(5),
            'expiry_reminder_sent_at' => null,
            'token' => Str::random(32),
        ]);

        $response = $this->actingAs($this->adminUser)
            ->postJson("/admin/recordatorios-expiracion/{$lostPet->id}/enviar");

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'No hay email disponible para esta publicación (ni en usuario ni en contacto).',
            ]);

        Mail::assertNotSent(LostPetExpiryReminder::class);
    }

    public function test_api_returns_error_for_already_sent_reminder(): void
    {
        $lostPet = $this->createExpiredLostPet(5);
        $lostPet->update(['expiry_reminder_sent_at' => now()->subDay()]);

        $response = $this->actingAs($this->adminUser)
            ->postJson("/admin/recordatorios-expiracion/{$lostPet->id}/enviar");

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
            ]);

        Mail::assertNotSent(LostPetExpiryReminder::class);
    }

    public function test_api_can_force_send_already_sent_reminder(): void
    {
        $lostPet = $this->createExpiredLostPet(5);
        $lostPet->update(['expiry_reminder_sent_at' => now()->subDay()]);

        $response = $this->actingAs($this->adminUser)
            ->postJson("/admin/recordatorios-expiracion/{$lostPet->id}/enviar", [
                'force' => true,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        Mail::assertSent(LostPetExpiryReminder::class);
    }

    public function test_api_returns_error_for_active_post(): void
    {
        $lostPet = $this->createActiveLostPet();

        $response = $this->actingAs($this->adminUser)
            ->postJson("/admin/recordatorios-expiracion/{$lostPet->id}/enviar");

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
            ]);

        Mail::assertNotSent(LostPetExpiryReminder::class);
    }

    public function test_api_returns_error_for_post_expired_too_long(): void
    {
        $lostPet = $this->createExpiredLostPet(20);

        $response = $this->actingAs($this->adminUser)
            ->postJson("/admin/recordatorios-expiracion/{$lostPet->id}/enviar");

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
            ]);

        Mail::assertNotSent(LostPetExpiryReminder::class);
    }

    public function test_api_can_force_send_for_post_expired_too_long(): void
    {
        $lostPet = $this->createExpiredLostPet(20);

        $response = $this->actingAs($this->adminUser)
            ->postJson("/admin/recordatorios-expiracion/{$lostPet->id}/enviar", [
                'force' => true,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
            ]);

        Mail::assertSent(LostPetExpiryReminder::class);
    }

    public function test_index_page_loads_successfully(): void
    {
        $response = $this->actingAs($this->adminUser)
            ->get('/admin/recordatorios-expiracion');

        $response->assertStatus(200);
        $response->assertViewIs('admin.expiry-reminders.index');
    }

    public function test_each_filter_lists_only_its_posts(): void
    {
        $pending = $this->createExpiredLostPet(5);
        $active = $this->createActiveLostPet();
        $reminded = $this->createExpiredLostPet(7);
        $reminded->update(['expiry_reminder_sent_at' => now()]);
        $tooOld = $this->createExpiredLostPet(40);

        $expectations = [
            'unknown' => [$pending, $active, $reminded, $tooOld],
            'expired' => [$pending, $reminded, $tooOld],
            'reminded' => [$reminded],
            'pending' => [$pending],
        ];

        foreach ($expectations as $filter => $expected) {
            $response = $this->actingAs($this->adminUser)
                ->get(route('admin.expiry-reminders.index', ['filter' => $filter]));

            $response->assertOk();
            $listed = collect($response->viewData('posts')->items())->pluck('id')->sort()->values()->all();

            $this->assertSame(
                collect($expected)->pluck('id')->sort()->values()->all(),
                $listed,
                "Filter '{$filter}' listed the wrong posts."
            );
        }
    }

    public function test_pending_filter_includes_posts_with_contact_email(): void
    {
        // Create contact with email
        $contactWithEmail = Contact::factory()->create([
            'email' => 'contact-pending@example.com',
        ]);

        // Create expired lost pet WITHOUT a user but WITH contact email
        $lostPet = LostPet::factory()->create([
            'user_id' => null,
            'contact_id' => $contactWithEmail->id,
            'location_id' => $this->location->id,
            'status' => PostStatus::ACTIVE->value,
            'expires_at' => now()->subDays(5),
            'expiry_reminder_sent_at' => null,
            'token' => Str::random(32),
        ]);

        $response = $this->actingAs($this->adminUser)
            ->get('/admin/recordatorios-expiracion?filter=pending');

        $response->assertStatus(200);
        $response->assertSee('contact-pending@example.com');
    }

    public function test_index_displays_user_email_with_source(): void
    {
        $lostPet = $this->createExpiredLostPet(5);

        $response = $this->actingAs($this->adminUser)
            ->get('/admin/recordatorios-expiracion');

        $response->assertStatus(200);
        $response->assertSee($this->regularUser->email);
        $response->assertSee('(Usuario)');
    }

    public function test_index_displays_contact_email_when_no_user_assigned(): void
    {
        // Create contact with email
        $contactWithEmail = Contact::factory()->create([
            'email' => 'fallback@example.com',
        ]);

        // Create lost pet WITHOUT a user (user_id is nullable)
        $lostPet = LostPet::factory()->create([
            'user_id' => null,
            'contact_id' => $contactWithEmail->id,
            'location_id' => $this->location->id,
            'status' => PostStatus::ACTIVE->value,
            'expires_at' => now()->subDays(5),
            'expiry_reminder_sent_at' => null,
            'token' => Str::random(32),
        ]);

        $response = $this->actingAs($this->adminUser)
            ->get('/admin/recordatorios-expiracion');

        $response->assertStatus(200);
        $response->assertSee('fallback@example.com');
        $response->assertSee('(Contacto)');
    }

    public function test_index_displays_sin_email_when_no_email_available(): void
    {
        // Create contact without email
        $contactWithoutEmail = Contact::factory()->create([
            'email' => null,
        ]);

        // Create lost pet WITHOUT a user and contact has no email
        $lostPet = LostPet::factory()->create([
            'user_id' => null,
            'contact_id' => $contactWithoutEmail->id,
            'location_id' => $this->location->id,
            'status' => PostStatus::ACTIVE->value,
            'expires_at' => now()->subDays(5),
            'expiry_reminder_sent_at' => null,
            'token' => Str::random(32),
        ]);

        $response = $this->actingAs($this->adminUser)
            ->get('/admin/recordatorios-expiracion');

        $response->assertStatus(200);
        $response->assertSee('Sin email');
        $response->assertDontSee('(Usuario)');
        $response->assertDontSee('(Contacto)');
    }

    protected function createExpiredLostPet(int $daysAgo): LostPet
    {
        return LostPet::factory()->create([
            'user_id' => $this->regularUser->id,
            'contact_id' => $this->contact->id,
            'location_id' => $this->location->id,
            'status' => PostStatus::ACTIVE->value,
            'expires_at' => now()->subDays($daysAgo),
            'expiry_reminder_sent_at' => null,
            'token' => Str::random(32),
        ]);
    }

    protected function createActiveLostPet(): LostPet
    {
        return LostPet::factory()->create([
            'user_id' => $this->regularUser->id,
            'contact_id' => $this->contact->id,
            'location_id' => $this->location->id,
            'status' => PostStatus::ACTIVE->value,
            'expires_at' => now()->addDays(10),
            'token' => Str::random(32),
        ]);
    }

    public function test_a_user_without_the_permission_cannot_open_the_panel(): void
    {
        $this->actingAs(User::factory()->create(['email_verified_at' => now()]))
            ->get(route('admin.expiry-reminders.index'))
            ->assertForbidden();
    }

    public function test_the_filter_counters_ignore_the_active_filter(): void
    {
        $this->createExpiredLostPet(3);

        $this->createExpiredLostPet(40)->update(['expiry_reminder_sent_at' => now()]);

        $response = $this->actingAs($this->adminUser)
            ->get(route('admin.expiry-reminders.index', ['filter' => 'reminded']));

        $response->assertOk();
        $stats = $response->viewData('stats');

        $this->assertSame(2, $stats['total']);
        $this->assertSame(1, $stats['reminded']);
        $this->assertSame(1, $stats['pending']);
        $this->assertSame(2, $stats['expired']);
        $this->assertSame(1, $response->viewData('posts')->total());
    }

    public function test_each_row_links_the_pet_profile_by_its_record_id(): void
    {
        $lostPet = $this->createExpiredLostPet(2);

        $response = $this->actingAs($this->adminUser)
            ->get(route('admin.expiry-reminders.index'));

        $response->assertOk();
        $row = collect($response->viewData('rows'))->firstWhere(
            fn (array $row): bool => $row['post']->is($lostPet)
        );

        $this->assertSame($lostPet->petable_id, $row['petId']);
        $this->assertNotNull($row['profileUrl']);
        $this->assertSame(PostStatus::ACTIVE, $row['status']);
    }

    public function test_an_unknown_filter_falls_back_to_all(): void
    {
        $response = $this->actingAs($this->adminUser)
            ->get(route('admin.expiry-reminders.index', ['filter' => 'inexistente']));

        $response->assertOk();
        $this->assertNull($response->viewData('filter'));
    }
}
