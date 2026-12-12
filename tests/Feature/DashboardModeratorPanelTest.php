<?php

namespace Tests\Feature;

use App\Models\Contact;
use App\Models\FormSubmission;
use App\Models\LostPet;
use App\Models\User;
use App\Services\Dashboard\ModeratorPanel;
use App\Utils\Enums\FormType;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

#[CoversClass(ModeratorPanel::class)]
class DashboardModeratorPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['root', 'admin', 'moderator', 'support'] as $role) {
            Role::create(['name' => $role]);
        }

        foreach (['view system activity', 'view pet', 'view reunited', 'view form submissions', 'view dashboard'] as $permission) {
            Permission::create(['name' => $permission]);
        }
    }

    protected function moderator(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole('moderator');

        return $user;
    }

    protected function admin(): User
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole('admin');
        $user->givePermissionTo('view system activity');

        return $user;
    }

    protected function submission(array $attributes = []): FormSubmission
    {
        return FormSubmission::factory()->create(array_merge([
            'type' => FormType::LOST_DOG->value,
            'reportable_id' => null,
            'reportable_type' => null,
            'process_count' => 0,
        ], $attributes));
    }

    /**
     * Matches the `pending` filter in ExpiryRemindersController.
     */
    protected function postAwaitingReminder(array $attributes = []): LostPet
    {
        return LostPet::factory()->create(array_merge([
            'status' => PostStatus::ACTIVE->value,
            'expires_at' => now()->subDays(5),
            'expiry_reminder_sent_at' => null,
            'contact_id' => Contact::factory()->create(['email' => 'dueno@example.test'])->id,
        ], $attributes));
    }

    public function test_stats_count_pending_stuck_reunions_and_reminders(): void
    {
        $user = $this->moderator();

        $this->submission();
        $this->submission(['process_count' => 5]);
        $this->submission(['type' => FormType::REUNITED_PET->value]);
        $this->submission(['reportable_id' => 1, 'reportable_type' => LostPet::class]);

        $this->postAwaitingReminder();

        $stats = collect($this->actingAs($user)->get(route('dashboard'))->assertOk()->viewData('stats'))->keyBy('label');

        $this->assertSame('3', $stats['Formularios pendientes']['value']);
        $this->assertSame('1', $stats['Formularios trabados']['value']);
        $this->assertSame('1', $stats['Reencuentros a confirmar']['value']);
        $this->assertSame('1', $stats['Recordatorios por enviar']['value']);
    }

    public function test_the_queue_lists_the_oldest_unprocessed_submissions_first(): void
    {
        $user = $this->moderator();

        $this->submission(['event_id' => 'NEW-1', 'created_at' => now()->subMinutes(5)]);
        $this->submission(['event_id' => 'OLD-1', 'created_at' => now()->subDays(2)]);
        $this->submission(['event_id' => 'DONE-1', 'reportable_id' => 1, 'reportable_type' => LostPet::class]);

        $queue = $this->actingAs($user)->get(route('dashboard'))->viewData('queue');

        $this->assertCount(2, $queue);
        $this->assertSame('OLD-1', $queue[0]['reference']);
        $this->assertSame('NEW-1', $queue[1]['reference']);
        $this->assertSame('Perdido', $queue[0]['type']);
    }

    public function test_the_queue_flags_submissions_auto_processing_gave_up_on(): void
    {
        $user = $this->moderator();

        $this->submission(['process_count' => 5]);

        $queue = $this->actingAs($user)->get(route('dashboard'))->viewData('queue');

        $this->assertTrue($queue[0]['stuck']);
        $this->assertSame(5, $queue[0]['attempts']);
    }

    public function test_queue_rows_link_to_the_screen_that_handles_that_type(): void
    {
        $user = $this->moderator();

        $quickSighting = $this->submission(['type' => 'QS', 'created_at' => now()->subDays(3)]);
        $this->submission(['type' => FormType::REUNITED_PET->value, 'created_at' => now()->subDays(2)]);
        $this->submission(['type' => FormType::FOUND_CAT->value, 'created_at' => now()->subDay()]);

        $queue = $this->actingAs($user)->get(route('dashboard'))->viewData('queue');

        $this->assertSame(route('admin.quick-sightings.show', $quickSighting), $queue[0]['url']);
        $this->assertSame('Avistamiento rápido', $queue[0]['type']);

        $this->assertSame(route('admin.reunited.index'), $queue[1]['url']);
        $this->assertSame('Reencuentro', $queue[1]['type']);

        $this->assertSame(route('admin.submissions.index'), $queue[2]['url']);
        $this->assertSame('Encontrado', $queue[2]['type']);
    }

    public function test_reminders_exclude_posts_already_reminded_or_out_of_the_window(): void
    {
        $user = $this->moderator();

        $this->postAwaitingReminder(['pet_name' => 'Pendiente']);
        $this->postAwaitingReminder(['pet_name' => 'Ya avisado', 'expiry_reminder_sent_at' => now()]);
        $this->postAwaitingReminder(['pet_name' => 'Muy vieja', 'expires_at' => now()->subDays(40)]);
        $this->postAwaitingReminder(['pet_name' => 'Todavía vigente', 'expires_at' => now()->addDays(5)]);
        $this->postAwaitingReminder(['pet_name' => 'Reencontrada', 'status' => PostStatus::REUNITED->value]);

        $response = $this->actingAs($user)->get(route('dashboard'))->assertOk();

        $expiring = $response->viewData('expiring');

        $this->assertCount(1, $expiring);
        $this->assertSame('Pendiente', $expiring[0]['title']);

        $stats = collect($response->viewData('stats'))->keyBy('label');
        $this->assertSame('1', $stats['Recordatorios por enviar']['value']);
    }

    public function test_reminders_require_an_email_to_send_to(): void
    {
        $user = $this->moderator();

        $this->postAwaitingReminder([
            'pet_name' => 'Sin contacto',
            'user_id' => null,
            'contact_id' => Contact::factory()->create(['email' => null])->id,
        ]);

        $this->assertSame([], $this->actingAs($user)->get(route('dashboard'))->viewData('expiring'));
    }

    public function test_a_moderator_without_the_permission_gets_no_activity_feed(): void
    {
        $user = $this->moderator();

        activity()->log('hizo algo');

        $this->assertSame([], $this->actingAs($user)->get(route('dashboard'))->viewData('activity'));
    }

    public function test_a_user_with_the_permission_sees_recent_activity(): void
    {
        $user = $this->admin();

        activity()->causedBy($user)->log('procesó un formulario');

        $activity = $this->actingAs($user)->get(route('dashboard'))->assertOk()->viewData('activity');

        $this->assertCount(1, $activity);
        $this->assertStringContainsString('procesó un formulario', $activity[0]['title']);
        $this->assertStringContainsString($user->name, $activity[0]['title']);
    }

    public function test_the_panel_renders_with_nothing_pending(): void
    {
        $user = $this->moderator();

        $response = $this->actingAs($user)->get(route('dashboard'))->assertOk();

        $this->assertSame([], $response->viewData('queue'));
        $this->assertSame([], $response->viewData('expiring'));

        $stats = collect($response->viewData('stats'))->keyBy('label');
        $this->assertSame('0', $stats['Formularios pendientes']['value']);
    }
}
