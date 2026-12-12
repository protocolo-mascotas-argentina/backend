<?php

namespace Tests\Feature\Support;

use App\Actions\PurgeFormSubmission;
use App\Http\Controllers\Admin\DeleteSubmissionController;
use App\Models\Contact;
use App\Models\FormSubmission;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Utils\Enums\FormType;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(PurgeFormSubmission::class)]
#[CoversClass(DeleteSubmissionController::class)]
class PurgeFormSubmissionTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{submission: FormSubmission, post: LostPet, pet: Pet, contact: Contact, location: Location}
     */
    private function submissionWithPost(): array
    {
        $pet = Pet::factory()->create();
        $contact = Contact::factory()->create();
        $location = Location::factory()->create();

        $post = LostPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'contact_id' => $contact->id,
            'location_id' => $location->id,
        ]);

        $submission = FormSubmission::create([
            'event_id' => date('Ymd').'-LD-'.str()->random(20),
            'type' => FormType::LOST_DOG->value,
            'form_id' => 'lost-dog-v1',
            'payload' => json_encode(['pet_name' => 'Toto']),
        ]);

        $submission->reportable()->associate($post);
        $submission->save();

        return compact('submission', 'post', 'pet', 'contact', 'location');
    }

    private function root(): User
    {
        $this->seed(RolesPermissionsSeeder::class);

        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole('root');

        return $user;
    }

    private function admin(): User
    {
        $this->seed(RolesPermissionsSeeder::class);

        $user = User::factory()->create(['email_verified_at' => now()]);
        $user->assignRole('admin');

        return $user;
    }

    /**
     * The command used to call delete() on a soft-deleting model, so the row
     * stayed in the table holding the unique event_id — the submission looked
     * gone from the listing but was never actually deleted.
     */
    public function test_the_command_deletes_the_submission_for_good(): void
    {
        ['submission' => $submission] = $this->submissionWithPost();

        $this->artisan('app:delete-form-submission', [
            'token' => $submission->event_id,
            '--force' => true,
        ])->assertSuccessful();

        $this->assertDatabaseCount('form_submissions', 0);
    }

    public function test_the_command_deletes_the_post_the_submission_created(): void
    {
        ['submission' => $submission, 'post' => $post, 'pet' => $pet, 'contact' => $contact, 'location' => $location] = $this->submissionWithPost();

        $this->artisan('app:delete-form-submission', [
            'token' => $submission->event_id,
            '--force' => true,
        ])->assertSuccessful();

        $this->assertDatabaseMissing('lost_pets', ['id' => $post->id]);
        $this->assertDatabaseMissing('pets', ['id' => $pet->id]);
        $this->assertDatabaseMissing('contacts', ['id' => $contact->id]);
        $this->assertDatabaseMissing('locations', ['id' => $location->id]);
    }

    /**
     * Posts do not soft-delete, so a submission can point at a row that is
     * already gone. The purge has to finish rather than blow up on it.
     */
    public function test_it_purges_a_submission_whose_post_is_already_gone(): void
    {
        ['submission' => $submission, 'post' => $post] = $this->submissionWithPost();
        $post->delete();

        $summary = app(PurgeFormSubmission::class)->execute($submission);

        $this->assertNull($summary['post']);
        $this->assertNull($summary['pet']);
        $this->assertDatabaseCount('form_submissions', 0);
    }

    public function test_a_soft_deleted_submission_can_still_be_purged(): void
    {
        ['submission' => $submission] = $this->submissionWithPost();
        $submission->delete();

        $this->artisan('app:delete-form-submission', [
            'token' => $submission->event_id,
            '--force' => true,
        ])->assertSuccessful();

        $this->assertDatabaseCount('form_submissions', 0);
    }

    public function test_it_keeps_a_contact_and_location_shared_with_another_post(): void
    {
        ['submission' => $submission, 'contact' => $contact, 'location' => $location] = $this->submissionWithPost();

        $other = LostPet::factory()->create([
            'contact_id' => $contact->id,
            'location_id' => $location->id,
        ]);

        $summary = app(PurgeFormSubmission::class)->execute($submission);

        $this->assertTrue($summary['kept_contact']);
        $this->assertTrue($summary['kept_location']);
        $this->assertDatabaseHas('contacts', ['id' => $contact->id]);
        $this->assertDatabaseHas('locations', ['id' => $location->id]);
        $this->assertDatabaseHas('lost_pets', ['id' => $other->id]);
    }

    public function test_it_handles_a_submission_that_never_produced_a_post(): void
    {
        $submission = FormSubmission::create([
            'event_id' => date('Ymd').'-LD-'.str()->random(20),
            'type' => FormType::LOST_DOG->value,
            'form_id' => 'lost-dog-v1',
            'payload' => json_encode([]),
        ]);

        $this->artisan('app:delete-form-submission', [
            'token' => $submission->event_id,
            '--force' => true,
        ])->assertSuccessful();

        $this->assertDatabaseCount('form_submissions', 0);
    }

    public function test_the_command_says_so_when_the_token_does_not_exist(): void
    {
        $this->artisan('app:delete-form-submission', ['token' => 'no-such-token', '--force' => true])
            ->expectsOutputToContain("No form submission found for token 'no-such-token'.")
            ->assertFailed();
    }

    public function test_the_command_deletes_nothing_when_the_prompt_is_declined(): void
    {
        ['submission' => $submission, 'post' => $post] = $this->submissionWithPost();

        $this->artisan('app:delete-form-submission', ['token' => $submission->event_id])
            ->expectsConfirmation("Delete {$submission->event_id} and everything it created? This cannot be undone.", 'no')
            ->assertSuccessful();

        $this->assertDatabaseHas('form_submissions', ['id' => $submission->id]);
        $this->assertDatabaseHas('lost_pets', ['id' => $post->id]);
    }

    public function test_root_can_purge_a_submission_and_its_post_from_the_admin(): void
    {
        ['submission' => $submission, 'post' => $post, 'pet' => $pet] = $this->submissionWithPost();

        $response = $this->actingAs($this->root())
            ->delete(route('admin.submissions.purge', $submission->id), ['reason' => 'Duplicado del caso MMN 123']);

        $response->assertRedirect(route('admin.submissions.index'));
        $response->assertSessionHas('status');

        $this->assertDatabaseCount('form_submissions', 0);
        $this->assertDatabaseMissing('lost_pets', ['id' => $post->id]);
        $this->assertDatabaseMissing('pets', ['id' => $pet->id]);
        $this->assertDatabaseHas('activity_log', ['description' => "purgó formulario {$submission->event_id} y su publicación con motivo 'Duplicado del caso MMN 123'"]);
    }

    public function test_purging_requires_a_reason(): void
    {
        ['submission' => $submission] = $this->submissionWithPost();

        $this->actingAs($this->root())
            ->delete(route('admin.submissions.purge', $submission->id), ['reason' => ''])
            ->assertSessionHasErrors('reason');

        $this->assertDatabaseHas('form_submissions', ['id' => $submission->id]);
    }

    public function test_an_admin_who_is_not_root_cannot_purge(): void
    {
        ['submission' => $submission, 'post' => $post] = $this->submissionWithPost();

        $this->actingAs($this->admin())
            ->delete(route('admin.submissions.purge', $submission->id), ['reason' => 'Quiero borrar todo'])
            ->assertForbidden();

        $this->assertDatabaseHas('form_submissions', ['id' => $submission->id]);
        $this->assertDatabaseHas('lost_pets', ['id' => $post->id]);
    }

    public function test_the_danger_button_is_only_rendered_for_root(): void
    {
        ['submission' => $submission] = $this->submissionWithPost();

        $this->actingAs($this->root())
            ->get(route('admin.submissions.destroy-form', $submission->id))
            ->assertSee('Eliminar todo definitivamente');

        $this->actingAs($this->admin())
            ->get(route('admin.submissions.destroy-form', $submission->id))
            ->assertDontSee('Eliminar todo definitivamente');
    }
}
