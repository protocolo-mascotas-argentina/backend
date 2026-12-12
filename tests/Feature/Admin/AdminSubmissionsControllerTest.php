<?php

namespace Tests\Feature\Admin;

use App\Http\Controllers\Admin\AdminSubmissionsController;
use App\Models\FormSubmission;
use App\Models\LostPet;
use App\Models\User;
use App\Utils\Enums\FormType;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(AdminSubmissionsController::class)]
class AdminSubmissionsControllerTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::firstOrCreate(['name' => 'view form submissions']);
        Permission::firstOrCreate(['name' => 'delete form submissions']);
    }

    private function moderator(): User
    {
        $user = User::factory()->create();
        $user->givePermissionTo('view form submissions');

        return $user;
    }

    private function submission(array $attributes = [], array $payload = []): FormSubmission
    {
        return FormSubmission::factory()->create(array_merge([
            'payload' => json_encode(array_merge(['pet_name' => 'Sin nombre'], $payload)),
        ], $attributes));
    }

    public function test_moderator_can_view_submissions_index(): void
    {
        $submission = $this->submission([], ['pet_name' => 'Firulais']);

        $response = $this->actingAs($this->moderator())->get(route('admin.submissions.index'));

        $response->assertOk();
        $response->assertViewIs('admin.submissions.index');
        $response->assertSee($submission->event_id);
        $response->assertSee('Firulais');
    }

    public function test_user_without_permission_cannot_view_submissions_index(): void
    {
        $response = $this->actingAs(User::factory()->create())->get(route('admin.submissions.index'));

        $response->assertForbidden();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('admin.submissions.index'))->assertRedirect(route('login'));
    }

    public function test_search_filters_by_event_id(): void
    {
        $target = $this->submission(['event_id' => '20260101-LD-UNIQUEEVENTCODE']);
        $other = $this->submission(['event_id' => '20260101-LD-OTHEREVENTCODE']);

        $response = $this->actingAs($this->moderator())
            ->get(route('admin.submissions.index', ['search' => 'UNIQUEEVENTCODE']));

        $response->assertOk();
        $response->assertSee($target->event_id);
        $response->assertDontSee($other->event_id);
    }

    public function test_search_filters_by_pet_name_inside_the_payload(): void
    {
        $target = $this->submission([], ['pet_name' => 'Zuleimatarget']);
        $other = $this->submission([], ['pet_name' => 'Otronombre']);

        $response = $this->actingAs($this->moderator())
            ->get(route('admin.submissions.index', ['search' => 'Zuleimatarget']));

        $response->assertOk();
        $response->assertSee($target->event_id);
        $response->assertDontSee($other->event_id);
    }

    public function test_search_filters_by_user_email(): void
    {
        $owner = User::factory()->create(['email' => 'submitter-unique@test.com']);
        $target = $this->submission(['user_id' => $owner->id]);
        $other = $this->submission();

        $response = $this->actingAs($this->moderator())
            ->get(route('admin.submissions.index', ['search' => 'submitter-unique@test.com']));

        $response->assertOk();
        $response->assertSee($target->event_id);
        $response->assertDontSee($other->event_id);
    }

    public function test_type_filter_only_keeps_the_selected_form_type(): void
    {
        $lost = $this->submission(['type' => FormType::LOST_DOG->value]);
        $found = $this->submission(['type' => FormType::FOUND_DOG->value]);

        $response = $this->actingAs($this->moderator())
            ->get(route('admin.submissions.index', ['type' => FormType::FOUND_DOG->value]));

        $response->assertOk();
        $response->assertViewHas('currentType', FormType::FOUND_DOG->value);
        $response->assertSee($found->event_id);
        $response->assertDontSee($lost->event_id);
    }

    public function test_unknown_type_filter_is_ignored(): void
    {
        $submission = $this->submission();

        $response = $this->actingAs($this->moderator())
            ->get(route('admin.submissions.index', ['type' => 'XX']));

        $response->assertOk();
        $response->assertViewHas('currentType', null);
        $response->assertSee($submission->event_id);
    }

    public function test_pending_status_only_shows_submissions_without_a_post(): void
    {
        $pending = $this->submission();
        $processed = $this->submission([
            'reportable_type' => LostPet::class,
            'reportable_id' => LostPet::factory()->create()->id,
        ]);

        $response = $this->actingAs($this->moderator())
            ->get(route('admin.submissions.index', ['status' => 'pendientes']));

        $response->assertOk();
        $response->assertSee($pending->event_id);
        $response->assertDontSee($processed->event_id);
    }

    public function test_processed_status_only_shows_submissions_with_a_post(): void
    {
        $pending = $this->submission();
        $processed = $this->submission([
            'reportable_type' => LostPet::class,
            'reportable_id' => LostPet::factory()->create()->id,
        ]);

        $response = $this->actingAs($this->moderator())
            ->get(route('admin.submissions.index', ['status' => 'procesados']));

        $response->assertOk();
        $response->assertSee($processed->event_id);
        $response->assertDontSee($pending->event_id);
    }

    public function test_unstructured_status_only_shows_posts_without_a_pet(): void
    {
        $structuredPost = LostPet::factory()->create();
        $structured = $this->submission([
            'reportable_type' => LostPet::class,
            'reportable_id' => $structuredPost->id,
        ]);

        $orphanPost = LostPet::factory()->create();
        $orphanPost->petable()->dissociate()->save();
        $unstructured = $this->submission([
            'reportable_type' => LostPet::class,
            'reportable_id' => $orphanPost->id,
        ]);

        $response = $this->actingAs($this->moderator())
            ->get(route('admin.submissions.index', ['status' => 'sin-estructura']));

        $response->assertOk();
        $response->assertSee($unstructured->event_id);
        $response->assertDontSee($structured->event_id);
    }

    public function test_deleted_status_only_shows_trashed_submissions(): void
    {
        $live = $this->submission();
        $trashed = $this->submission();
        $trashed->delete();

        $response = $this->actingAs($this->moderator())
            ->get(route('admin.submissions.index', ['status' => 'eliminados']));

        $response->assertOk();
        $response->assertSee($trashed->event_id);
        $response->assertDontSee($live->event_id);
    }

    public function test_index_sorts_by_date_in_both_directions(): void
    {
        $older = $this->submission([
            'event_id' => '20260101-LD-OLDERSORTCODE',
            'created_at' => now()->subDays(3),
        ]);
        $newer = $this->submission([
            'event_id' => '20260101-LD-NEWERSORTCODE',
            'created_at' => now()->subDay(),
        ]);

        $ascending = $this->actingAs($this->moderator())->get(route('admin.submissions.index', [
            'search' => 'SORTCODE',
            'sort' => 'fecha',
            'dir' => 'asc',
        ]));

        $ascending->assertOk();
        $ascending->assertViewHas('direction', 'asc');
        $ascending->assertSeeInOrder([$older->event_id, $newer->event_id]);

        $descending = $this->actingAs($this->moderator())->get(route('admin.submissions.index', [
            'search' => 'SORTCODE',
            'sort' => 'fecha',
            'dir' => 'desc',
        ]));

        $descending->assertOk();
        $descending->assertSeeInOrder([$newer->event_id, $older->event_id]);
    }

    public function test_unknown_sort_key_falls_back_to_date_descending(): void
    {
        $response = $this->actingAs($this->moderator())->get(route('admin.submissions.index', [
            'sort' => 'form_submissions.payload; drop table users',
            'dir' => 'sideways',
        ]));

        $response->assertOk();
        $response->assertViewHas('sort', 'fecha');
        $response->assertViewHas('direction', 'desc');
    }

    public function test_per_page_falls_back_to_the_default_when_out_of_range(): void
    {
        $response = $this->actingAs($this->moderator())
            ->get(route('admin.submissions.index', ['per_page' => 5000]));

        $response->assertOk();
        $response->assertViewHas('perPage', 50);
    }

    public function test_stats_count_the_whole_pipeline_regardless_of_filters(): void
    {
        $this->submission();
        $trashed = $this->submission();
        $trashed->delete();

        $response = $this->actingAs($this->moderator())
            ->get(route('admin.submissions.index', ['status' => 'pendientes']));

        $response->assertOk();

        $stats = $response->viewData('stats');

        $this->assertGreaterThanOrEqual(2, $stats['total']);
        $this->assertGreaterThanOrEqual(1, $stats['pending']);
        $this->assertGreaterThanOrEqual(1, $stats['deleted']);
        $this->assertGreaterThanOrEqual(1, $stats['recent']);
    }

    public function test_delete_action_is_hidden_without_the_delete_permission(): void
    {
        $submission = $this->submission();

        $response = $this->actingAs($this->moderator())->get(route('admin.submissions.index'));

        $response->assertOk();
        $response->assertDontSee(route('admin.submissions.destroy-form', $submission->id));
    }

    public function test_delete_action_is_shown_with_the_delete_permission(): void
    {
        $submission = $this->submission();
        $moderator = $this->moderator();
        $moderator->givePermissionTo('delete form submissions');

        $response = $this->actingAs($moderator)->get(route('admin.submissions.index'));

        $response->assertOk();
        $response->assertSee(route('admin.submissions.destroy-form', $submission->id));
    }
}
