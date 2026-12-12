<?php

namespace Tests\Feature;

use App\Http\Controllers\FormPhotoUploadController;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(FormPhotoUploadController::class)]
class FormPhotoUploadControllerTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        // Staging photos belongs to the pet forms, which only verified accounts reach.
        $this->actingAs(User::factory()->create());
    }

    public function test_upload_is_closed_to_guests(): void
    {
        Auth::logout();

        $eventId = '20260414-LD-abcdefghijklmnopqrst';

        $response = $this
            ->withSession(['form_event_ids' => [$eventId]])
            ->post(route('form-photos.store', ['eventId' => $eventId]), [
                'photo' => UploadedFile::fake()->image('dog.jpg'),
            ]);

        $response->assertRedirect(route('login'));
        $this->assertFalse(Storage::disk('public')->exists('uploads/'.$eventId));
    }

    public function test_upload_requires_event_id_to_be_allowed_in_session(): void
    {
        $eventId = '20260414-LD-abcdefghijklmnopqrst';

        $response = $this->post(route('form-photos.store', ['eventId' => $eventId]), [
            'photo' => UploadedFile::fake()->image('dog.jpg'),
        ]);

        $response->assertStatus(403);
        $response->assertJson(['error' => 'invalid_event_id']);
    }

    public function test_upload_stores_staged_photo_when_event_id_is_allowed(): void
    {
        $eventId = '20260414-LD-abcdefghijklmnopqrst';

        $response = $this
            ->withSession(['form_event_ids' => [$eventId]])
            ->post(route('form-photos.store', ['eventId' => $eventId]), [
                'photo' => UploadedFile::fake()->image('dog.jpg', 1200, 800),
            ]);

        $response->assertOk();
        $response->assertJsonStructure(['name', 'url']);

        $name = (string) $response->json('name');
        $this->assertMatchesRegularExpression('/^photo_[a-f0-9]{32}\.jpg$/', $name);
        $this->assertTrue(Storage::disk('public')->exists('uploads/'.$eventId.'/'.$name));
    }

    public function test_upload_enforces_the_configured_maximum_of_photos_per_event_id(): void
    {
        $eventId = '20260414-LD-abcdefghijklmnopqrst';

        for ($i = 1; $i <= (int) config('biz.form_photos.max'); $i++) {
            $name = 'photo_'.str_pad((string) $i, 32, 'a', STR_PAD_LEFT).'.jpg';
            Storage::disk('public')->put('uploads/'.$eventId.'/'.$name, 'existing-photo');
        }

        $response = $this
            ->withSession(['form_event_ids' => [$eventId]])
            ->post(route('form-photos.store', ['eventId' => $eventId]), [
                'photo' => UploadedFile::fake()->image('dog.jpg', 1200, 800),
            ]);

        $response->assertStatus(422);
        $response->assertJson(['error' => 'max_photos_reached']);
    }

    public function test_upload_rejects_a_photo_already_staged_for_the_event(): void
    {
        $eventId = '20260414-LD-abcdefghijklmnopqrst';

        $this->withSession(['form_event_ids' => [$eventId]])
            ->post(route('form-photos.store', ['eventId' => $eventId]), [
                'photo' => UploadedFile::fake()->image('dog.jpg', 1200, 800),
            ])
            ->assertOk();

        $response = $this
            ->withSession(['form_event_ids' => [$eventId]])
            ->post(route('form-photos.store', ['eventId' => $eventId]), [
                'photo' => UploadedFile::fake()->image('dog-again.jpg', 1200, 800),
            ]);

        $response->assertStatus(422);
        $response->assertJson(['error' => 'duplicate_photo']);
        $this->assertCount(1, Storage::disk('public')->files('uploads/'.$eventId));
    }

    public function test_upload_accepts_a_different_photo_for_the_same_event(): void
    {
        $eventId = '20260414-LD-abcdefghijklmnopqrst';

        $this->withSession(['form_event_ids' => [$eventId]])
            ->post(route('form-photos.store', ['eventId' => $eventId]), [
                'photo' => UploadedFile::fake()->image('dog.jpg', 1200, 800),
            ])
            ->assertOk();

        $this->withSession(['form_event_ids' => [$eventId]])
            ->post(route('form-photos.store', ['eventId' => $eventId]), [
                'photo' => UploadedFile::fake()->image('dog-side.jpg', 800, 600),
            ])
            ->assertOk();

        $this->assertCount(2, Storage::disk('public')->files('uploads/'.$eventId));
    }

    public function test_destroy_deletes_existing_staged_photo(): void
    {
        $eventId = '20260414-LD-abcdefghijklmnopqrst';
        $name = 'photo_aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa.jpg';

        Storage::disk('public')->put('uploads/'.$eventId.'/'.$name, 'staged-photo');

        $response = $this
            ->withSession(['form_event_ids' => [$eventId]])
            ->delete(route('form-photos.destroy', ['eventId' => $eventId, 'name' => $name]));

        $response->assertOk();
        $response->assertJson(['status' => 'ok']);
        $this->assertFalse(Storage::disk('public')->exists('uploads/'.$eventId.'/'.$name));
    }

    public function test_destroy_rejects_invalid_photo_name(): void
    {
        $eventId = '20260414-LD-abcdefghijklmnopqrst';

        $response = $this
            ->withSession(['form_event_ids' => [$eventId]])
            ->delete(route('form-photos.destroy', ['eventId' => $eventId, 'name' => 'evil.jpg']));

        $response->assertStatus(422);
        $response->assertJson(['error' => 'invalid_name']);
    }

    public function test_upload_rejects_non_image_mime(): void
    {
        $eventId = '20260414-LD-abcdefghijklmnopqrst';

        $response = $this
            ->withSession(['form_event_ids' => [$eventId]])
            ->postJson(route('form-photos.store', ['eventId' => $eventId]), [
                'photo' => UploadedFile::fake()->create('evil.pdf', 50, 'application/pdf'),
            ]);

        $response->assertStatus(422);
    }

    public function test_upload_accepts_a_file_at_the_configured_size_limit(): void
    {
        $eventId = '20260414-LD-abcdefghijklmnopqrst';

        $response = $this
            ->withSession(['form_event_ids' => [$eventId]])
            ->postJson(route('form-photos.store', ['eventId' => $eventId]), [
                'photo' => UploadedFile::fake()->image('heavy.jpg')->size(
                    (int) config('biz.form_photos.max_size_mb') * 1024
                ),
            ]);

        $response->assertOk();
        $response->assertJsonStructure(['name', 'url']);
    }

    public function test_upload_rejects_oversize_file(): void
    {
        $eventId = '20260414-LD-abcdefghijklmnopqrst';

        $response = $this
            ->withSession(['form_event_ids' => [$eventId]])
            ->postJson(route('form-photos.store', ['eventId' => $eventId]), [
                'photo' => UploadedFile::fake()->image('huge.jpg')->size(11 * 1024),
            ]);

        $response->assertStatus(422);
    }

    public function test_destroy_rejects_event_id_not_in_session(): void
    {
        $eventId = '20260414-LD-abcdefghijklmnopqrst';
        $name = 'photo_aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa.jpg';

        $response = $this->deleteJson(
            route('form-photos.destroy', ['eventId' => $eventId, 'name' => $name])
        );

        $response->assertStatus(403);
    }
}
