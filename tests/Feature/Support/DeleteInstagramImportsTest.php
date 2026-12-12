<?php

namespace Tests\Feature\Support;

use App\Actions\PurgeExternalPost;
use App\Console\Commands\Support\DeleteInstagramImports;
use App\Models\Contact;
use App\Models\ExternalPost;
use App\Models\FormSubmission;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Utils\Enums\ExternalPostStatus;
use App\Utils\Enums\FormType;
use App\Utils\Enums\Source;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(DeleteInstagramImports::class)]
#[CoversClass(PurgeExternalPost::class)]
class DeleteInstagramImportsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A fully processed import: external post, synthesized form submission,
     * post, pet, contact, location and the photos staged on disk.
     *
     * @return array{import: ExternalPost, submission: FormSubmission, post: LostPet, pet: Pet, contact: Contact, location: Location, event_id: string}
     */
    private function processedImport(): array
    {
        $eventId = date('Ymd').'-IG-'.str()->random(20);

        $pet = Pet::factory()->create(['source' => Source::Instagram->value]);
        $contact = Contact::factory()->create();
        $location = Location::factory()->create();

        $post = LostPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'contact_id' => $contact->id,
            'location_id' => $location->id,
            'token' => $eventId,
        ]);

        $submission = FormSubmission::create([
            'event_id' => $eventId,
            'type' => FormType::LOST_DOG->value,
            'form_id' => 0,
            'payload' => json_encode(['pet_name' => 'Toto']),
        ]);

        $submission->reportable()->associate($post);
        $submission->save();

        $import = ExternalPost::factory()->create([
            'event_id' => $eventId,
            'pet_id' => $pet->id,
            'postable_id' => $post->id,
            'postable_type' => LostPet::class,
            'status' => ExternalPostStatus::Processed->value,
        ]);

        Storage::disk('public')->put("uploads/{$eventId}/photo_abc.jpg", 'fake');

        return compact('import', 'submission', 'post', 'pet', 'contact', 'location') + ['event_id' => $eventId];
    }

    public function test_a_dry_run_reports_the_imports_without_deleting_anything(): void
    {
        $fixture = $this->processedImport();

        $this->artisan('app:delete-instagram-imports')
            ->expectsOutputToContain('Instagram imports found: 1')
            ->expectsOutputToContain('Dry run')
            ->assertSuccessful();

        $this->assertDatabaseHas('external_posts', ['id' => $fixture['import']->id]);
        $this->assertDatabaseHas('pets', ['id' => $fixture['pet']->id]);
        $this->assertTrue(Storage::disk('public')->exists("uploads/{$fixture['event_id']}/photo_abc.jpg"));
    }

    public function test_it_deletes_the_import_and_everything_it_created(): void
    {
        $fixture = $this->processedImport();

        $this->artisan('app:delete-instagram-imports --execute --force')
            ->assertSuccessful();

        $this->assertDatabaseMissing('external_posts', ['id' => $fixture['import']->id]);
        $this->assertDatabaseMissing('form_submissions', ['id' => $fixture['submission']->id]);
        $this->assertDatabaseMissing('lost_pets', ['id' => $fixture['post']->id]);
        $this->assertDatabaseMissing('pets', ['id' => $fixture['pet']->id]);
        $this->assertDatabaseMissing('contacts', ['id' => $fixture['contact']->id]);
        $this->assertDatabaseMissing('locations', ['id' => $fixture['location']->id]);
        $this->assertFalse(Storage::disk('public')->exists("uploads/{$fixture['event_id']}"));
    }

    /**
     * Answering no to the prompt has to leave the imports exactly where they were.
     */
    public function test_declining_the_confirmation_deletes_nothing(): void
    {
        $fixture = $this->processedImport();

        $this->artisan('app:delete-instagram-imports --execute')
            ->expectsConfirmation('Delete 1 Instagram import(s) and everything they created? This cannot be undone.', 'no')
            ->expectsOutputToContain('Nothing was deleted.')
            ->assertSuccessful();

        $this->assertDatabaseHas('external_posts', ['id' => $fixture['import']->id]);
        $this->assertDatabaseHas('pets', ['id' => $fixture['pet']->id]);
    }

    public function test_the_limit_option_caps_how_many_imports_are_deleted(): void
    {
        $first = $this->processedImport();
        $second = $this->processedImport();

        $this->artisan('app:delete-instagram-imports --execute --force --limit=1')
            ->assertSuccessful();

        $this->assertDatabaseMissing('external_posts', ['id' => $first['import']->id]);
        $this->assertDatabaseMissing('pets', ['id' => $first['pet']->id]);

        $this->assertDatabaseHas('external_posts', ['id' => $second['import']->id]);
        $this->assertDatabaseHas('pets', ['id' => $second['pet']->id]);
    }

    public function test_a_bogus_limit_is_rejected_before_anything_is_deleted(): void
    {
        $fixture = $this->processedImport();

        $this->artisan('app:delete-instagram-imports --execute --force --limit=0')
            ->expectsOutputToContain('must be a positive whole number')
            ->assertFailed();

        $this->assertDatabaseHas('external_posts', ['id' => $fixture['import']->id]);
    }

    /**
     * Imports that never made it past the scrape have no event id, no post and
     * no pet. Deleting them must not touch anyone else's photos.
     */
    public function test_it_deletes_unprocessed_imports_without_touching_other_photos(): void
    {
        Storage::disk('public')->put('uploads/20260101-LD-someoneelse/photo_abc.jpg', 'fake');

        $import = ExternalPost::factory()->create([
            'event_id' => null,
            'status' => ExternalPostStatus::Pending->value,
        ]);

        $this->artisan('app:delete-instagram-imports --execute --force')
            ->assertSuccessful();

        $this->assertDatabaseMissing('external_posts', ['id' => $import->id]);
        $this->assertTrue(Storage::disk('public')->exists('uploads/20260101-LD-someoneelse/photo_abc.jpg'));
    }

    public function test_imports_from_other_sources_are_left_alone(): void
    {
        $instagram = ExternalPost::factory()->create();
        $other = ExternalPost::factory()->create(['source' => Source::Internal->value]);

        $this->artisan('app:delete-instagram-imports --execute --force')
            ->assertSuccessful();

        $this->assertDatabaseMissing('external_posts', ['id' => $instagram->id]);
        $this->assertDatabaseHas('external_posts', ['id' => $other->id]);
    }

    public function test_it_exits_early_when_there_is_nothing_to_delete(): void
    {
        $this->artisan('app:delete-instagram-imports --execute --force')
            ->expectsOutputToContain('No Instagram imports found.')
            ->assertSuccessful();
    }
}
