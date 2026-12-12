<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\AdminTestimonialsController;
use App\Models\Testimonial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(AdminTestimonialsController::class)]
class AdminTestimonialsControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Permission::firstOrCreate(['name' => 'view pet']);
        Permission::firstOrCreate(['name' => 'edit pet']);
        Permission::firstOrCreate(['name' => 'approve testimonial']);
    }

    private function updatePayload(array $overrides = []): array
    {
        return array_merge([
            'person_name' => 'Familia Pérez',
            'pet_name' => 'Firulais',
            'case_number' => '123',
            'rating' => 5,
            'public_message' => 'Volvió a casa',
            'priority' => 5,
        ], $overrides);
    }

    public function test_user_with_edit_pet_can_update_testimonial(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->givePermissionTo('edit pet');
        $testimonial = Testimonial::factory()->create();

        $this->actingAs($user)
            ->put(route('admin.testimonials.update', $testimonial), $this->updatePayload(['person_name' => 'Familia Gómez']))
            ->assertRedirect(route('admin.testimonials.edit', $testimonial));

        $this->assertSame('Familia Gómez', $testimonial->fresh()->person_name);
    }

    public function test_user_without_permission_cannot_update_testimonial(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $testimonial = Testimonial::factory()->create();

        $this->actingAs($user)
            ->put(route('admin.testimonials.update', $testimonial), $this->updatePayload())
            ->assertForbidden();
    }

    public function test_guest_cannot_approve_testimonial(): void
    {
        $testimonial = Testimonial::factory()->unapproved()->create();

        $this->patch(route('admin.testimonials.approve', $testimonial))
            ->assertRedirect(route('login'));
    }

    public function test_user_without_permission_cannot_approve_testimonial(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $testimonial = Testimonial::factory()->unapproved()->create();

        $this->actingAs($user)
            ->patch(route('admin.testimonials.approve', $testimonial))
            ->assertForbidden();
    }

    public function test_user_with_permission_can_approve_testimonial(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->givePermissionTo('approve testimonial');
        $testimonial = Testimonial::factory()->unapproved()->create();

        $this->actingAs($user)
            ->patch(route('admin.testimonials.approve', $testimonial))
            ->assertRedirect();

        $this->assertTrue($testimonial->fresh()->approved);
    }

    public function test_user_with_permission_can_reject_testimonial(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->givePermissionTo('approve testimonial');
        $testimonial = Testimonial::factory()->create(['approved' => true]);

        $this->actingAs($user)
            ->patch(route('admin.testimonials.reject', $testimonial))
            ->assertRedirect();

        $this->assertFalse($testimonial->fresh()->approved);
    }

    public function test_user_without_permission_cannot_reject_testimonial(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $testimonial = Testimonial::factory()->create(['approved' => true]);

        $this->actingAs($user)
            ->patch(route('admin.testimonials.reject', $testimonial))
            ->assertForbidden();
    }

    public function test_unchecking_approval_and_consent_actually_clears_them(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->givePermissionTo('edit pet');

        $testimonial = Testimonial::factory()->create(['approved' => true, 'consent' => true]);

        // Unchecked boxes submit nothing at all.
        $payload = $this->updatePayload();
        unset($payload['approved'], $payload['consent']);

        $this->actingAs($user)
            ->put(route('admin.testimonials.update', $testimonial), $payload)
            ->assertRedirect(route('admin.testimonials.edit', $testimonial));

        $testimonial->refresh();

        $this->assertFalse((bool) $testimonial->approved);
        $this->assertFalse((bool) $testimonial->consent);
    }

    public function test_the_index_filters_by_approval_state(): void
    {
        $pending = Testimonial::factory()->unapproved()->create();
        $approved = Testimonial::factory()->create(['approved' => true]);

        $ids = $this->actingAs($this->moderator())
            ->get(route('admin.testimonials.index', ['status' => 'pending']))
            ->assertOk()
            ->viewData('testimonials')
            ->pluck('id')
            ->all();

        $this->assertContains($pending->id, $ids);
        $this->assertNotContains($approved->id, $ids);
    }

    public function test_the_index_can_show_only_testimonials_with_consent(): void
    {
        $withConsent = Testimonial::factory()->create(['consent' => true]);
        $without = Testimonial::factory()->create(['consent' => false]);

        $ids = $this->actingAs($this->moderator())
            ->get(route('admin.testimonials.index', ['consent' => 1]))
            ->assertOk()
            ->viewData('testimonials')
            ->pluck('id')
            ->all();

        $this->assertContains($withConsent->id, $ids);
        $this->assertNotContains($without->id, $ids);
    }

    public function test_the_index_falls_back_to_safe_sorting_and_paging(): void
    {
        $response = $this->actingAs($this->moderator())
            ->get(route('admin.testimonials.index', [
                'sort' => 'private_message',
                'dir' => 'sideways',
                'per_page' => 7,
                'status' => 'inexistente',
            ]));

        $response->assertOk();
        $this->assertSame('fecha', $response->viewData('sort'));
        $this->assertSame('desc', $response->viewData('direction'));
        $this->assertSame(20, $response->viewData('perPage'));
        $this->assertNull($response->viewData('currentStatus'));
    }

    public function test_the_index_reports_moderation_counters(): void
    {
        Testimonial::factory()->unapproved()->create(['consent' => true]);
        Testimonial::factory()->create(['approved' => true, 'consent' => false]);

        $stats = $this->actingAs($this->moderator())
            ->get(route('admin.testimonials.index'))
            ->assertOk()
            ->viewData('stats');

        $this->assertSame(2, $stats['total']);
        $this->assertSame(1, $stats['pending']);
        $this->assertSame(1, $stats['approved']);
        $this->assertSame(1, $stats['with_consent']);
    }

    public function test_a_moderator_can_read_both_messages_before_approving(): void
    {
        $testimonial = Testimonial::factory()->unapproved()->create([
            'public_message' => 'Gracias a todos los que compartieron',
            'private_message' => 'Prefiero que no publiquen mi telefono',
        ]);

        $this->actingAs($this->moderator())
            ->get(route('admin.testimonials.show', $testimonial))
            ->assertOk()
            ->assertSee('Gracias a todos los que compartieron')
            ->assertSee('Prefiero que no publiquen mi telefono')
            ->assertSee('Pendiente');
    }

    public function test_the_detail_view_handles_a_missing_private_message(): void
    {
        $testimonial = Testimonial::factory()->unapproved()->create(['private_message' => null]);

        $this->actingAs($this->moderator())
            ->get(route('admin.testimonials.show', $testimonial))
            ->assertOk()
            ->assertSee('La persona no dejó un mensaje privado.');
    }

    public function test_a_user_without_permission_cannot_read_a_testimonial_detail(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $testimonial = Testimonial::factory()->unapproved()->create();

        $this->actingAs($user)
            ->get(route('admin.testimonials.show', $testimonial))
            ->assertForbidden();
    }

    private function moderator(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->givePermissionTo('view pet');

        return $user;
    }
}
