<?php

namespace Tests\Feature\Admin;

use App\Http\Controllers\Admin\EditSubmissionController;
use App\Http\Controllers\Admin\ReprocessSubmissionController;
use App\Jobs\ProcessFormSubmissionJob;
use App\Models\FormSubmission;
use App\Models\LostPet;
use App\Models\User;
use App\Utils\Enums\FormType;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Queue;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(EditSubmissionController::class)]
#[CoversClass(ReprocessSubmissionController::class)]
class AdminSubmissionEditTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::firstOrCreate(['name' => 'system']);
        Permission::firstOrCreate(['name' => 'view form submissions']);
    }

    private function operator(): User
    {
        $user = User::factory()->create();
        $user->givePermissionTo('system');

        return $user;
    }

    private function submission(array $payload = [], array $attributes = []): FormSubmission
    {
        return FormSubmission::factory()->create(array_merge([
            'type' => FormType::LOST_DOG->value,
            'payload' => json_encode(array_merge([
                'pet_name' => 'Firulais',
                'pet_gender' => 'M',
                'location_city' => 'Rosari',
                'contact_email' => 'flia@example.com',
                'uploaded_photos' => ['photo_'.str_repeat('a', 32).'.jpg'],
                'campo_raro' => 'valor',
            ], $payload)),
        ], $attributes));
    }

    public function test_operator_can_open_the_edit_screen(): void
    {
        $submission = $this->submission();

        $response = $this->actingAs($this->operator())->get(route('admin.submissions.edit', $submission));

        $response->assertOk();
        $response->assertViewIs('admin.submissions.edit');
        $response->assertSee($submission->event_id);
        $response->assertSee('Firulais');
        $response->assertSee('campo_raro');
    }

    public function test_user_without_system_permission_cannot_open_the_edit_screen(): void
    {
        $submission = $this->submission();

        $user = User::factory()->create();
        $user->givePermissionTo('view form submissions');

        $this->actingAs($user)
            ->get(route('admin.submissions.edit', $submission))
            ->assertForbidden();
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $submission = $this->submission();

        $this->get(route('admin.submissions.edit', $submission))->assertRedirect(route('login'));
    }

    public function test_operator_can_correct_a_field_leaving_the_rest_untouched(): void
    {
        $submission = $this->submission();

        $response = $this->actingAs($this->operator())->put(route('admin.submissions.update', $submission), [
            'mode' => 'fields',
            'fields' => [
                'pet_name' => 'Firulais',
                'location_city' => 'Rosario',
            ],
        ]);

        $response->assertRedirect(route('admin.submissions.edit', $submission));
        $response->assertSessionHas('status');

        $payload = $submission->fresh()->getPayload();

        $this->assertSame('Rosario', $payload['location_city']);
        $this->assertSame('M', $payload['pet_gender']);
        $this->assertSame('valor', $payload['campo_raro']);
        $this->assertSame(['photo_'.str_repeat('a', 32).'.jpg'], $payload['uploaded_photos']);
    }

    public function test_blank_field_is_stored_as_null(): void
    {
        $submission = $this->submission();

        $this->actingAs($this->operator())->put(route('admin.submissions.update', $submission), [
            'mode' => 'fields',
            'fields' => ['pet_breed' => ''],
        ])->assertRedirect();

        $payload = $submission->fresh()->getPayload();

        $this->assertArrayHasKey('pet_breed', $payload);
        $this->assertNull($payload['pet_breed']);
    }

    public function test_keys_outside_the_schema_cannot_be_injected_through_the_field_editor(): void
    {
        $submission = $this->submission();

        $this->actingAs($this->operator())->put(route('admin.submissions.update', $submission), [
            'mode' => 'fields',
            'fields' => [
                'pet_name' => 'Firulais',
                'uploaded_photos' => 'hackeado',
                'clave_inventada' => 'x',
            ],
        ])->assertRedirect();

        $payload = $submission->fresh()->getPayload();

        $this->assertSame(['photo_'.str_repeat('a', 32).'.jpg'], $payload['uploaded_photos']);
        $this->assertArrayNotHasKey('clave_inventada', $payload);
    }

    public function test_invalid_email_is_rejected(): void
    {
        $submission = $this->submission();

        $this->actingAs($this->operator())->put(route('admin.submissions.update', $submission), [
            'mode' => 'fields',
            'fields' => ['contact_email' => 'no-es-un-email'],
        ])->assertSessionHasErrors('fields.contact_email');

        $this->assertSame('flia@example.com', $submission->fresh()->getPayload()['contact_email']);
    }

    public function test_raw_json_editor_replaces_the_whole_payload(): void
    {
        $submission = $this->submission();

        $this->actingAs($this->operator())->put(route('admin.submissions.update', $submission), [
            'mode' => 'json',
            'payload' => json_encode(['pet_name' => 'Nuevo', 'campo_raro' => 'otro']),
        ])->assertRedirect();

        $this->assertSame(
            ['pet_name' => 'Nuevo', 'campo_raro' => 'otro'],
            $submission->fresh()->getPayload()
        );
    }

    public function test_invalid_json_is_rejected(): void
    {
        $submission = $this->submission();

        $this->actingAs($this->operator())->put(route('admin.submissions.update', $submission), [
            'mode' => 'json',
            'payload' => '{no es json',
        ])->assertSessionHasErrors('payload');

        $this->assertSame('Firulais', $submission->fresh()->getPayload()['pet_name']);
    }

    public function test_operator_can_dispatch_a_reprocess(): void
    {
        Queue::fake();

        $submission = $this->submission();

        $response = $this->actingAs($this->operator())
            ->post(route('admin.submissions.reprocess', $submission));

        $response->assertRedirect();
        $response->assertSessionHas('status');

        Queue::assertPushed(
            ProcessFormSubmissionJob::class,
            fn (ProcessFormSubmissionJob $job) => $job->formSubmission->is($submission)
        );
    }

    public function test_reprocess_is_refused_for_a_type_without_processor(): void
    {
        Queue::fake();

        $submission = $this->submission([], ['type' => FormType::REUNITED_DOG->value]);

        $response = $this->actingAs($this->operator())
            ->post(route('admin.submissions.reprocess', $submission));

        $response->assertRedirect();
        $response->assertSessionHas('error');

        Queue::assertNothingPushed();
    }

    public function test_edit_screen_warns_that_a_published_post_will_not_be_rewritten(): void
    {
        $submission = $this->submission();
        $submission->reportable()->associate(LostPet::factory()->create());
        $submission->save();

        $response = $this->actingAs($this->operator())->get(route('admin.submissions.edit', $submission));

        $response->assertOk();
        $response->assertSee('ya generó una publicación', false);
        $response->assertSee('no reescribe', false);
    }

    public function test_index_shows_the_edit_action_only_with_the_system_permission(): void
    {
        $submission = $this->submission();

        $viewer = User::factory()->create();
        $viewer->givePermissionTo('view form submissions');

        $this->actingAs($viewer)
            ->get(route('admin.submissions.index'))
            ->assertDontSee(route('admin.submissions.edit', $submission->id));

        $operator = $this->operator();
        $operator->givePermissionTo('view form submissions');

        $this->actingAs($operator)
            ->get(route('admin.submissions.index'))
            ->assertSee(route('admin.submissions.edit', $submission->id));
    }

    public function test_user_without_system_permission_cannot_reprocess(): void
    {
        Queue::fake();

        $submission = $this->submission();

        $user = User::factory()->create();
        $user->givePermissionTo('view form submissions');

        $this->actingAs($user)
            ->post(route('admin.submissions.reprocess', $submission))
            ->assertForbidden();

        Queue::assertNothingPushed();
    }
}
