<?php

namespace Tests\Feature\QuickPost;

use App\Actions\CorrectQuickPostPhone;
use App\Http\Controllers\QuickPostPhoneController;
use App\Models\Contact;
use App\Models\FormSubmission;
use App\Models\FoundPet;
use App\Models\Pet;
use App\Models\User;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use App\View\Components\QuickPost\PublishedNotice;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(QuickPostPhoneController::class)]
#[CoversClass(CorrectQuickPostPhone::class)]
#[CoversClass(PublishedNotice::class)]
class QuickPostPhoneTest extends TestCase
{
    use RefreshDatabase;

    private User $holder;

    protected function setUp(): void
    {
        parent::setUp();

        $this->holder = User::factory()->create(['phone' => '2214567890']);
    }

    public function test_the_success_page_reads_the_phone_back_to_the_family_only(): void
    {
        $submission = $this->published();

        $this->actingAs($this->holder)
            ->get(route('submissions.complete', ['token' => $submission->event_id]))
            ->assertOk()
            ->assertSee('Te van a contactar al')
            ->assertSee('221 456-7890')
            ->assertSee('Corregir');

        $this->actingAs(User::factory()->create())
            ->get(route('submissions.complete', ['token' => $submission->event_id]))
            ->assertOk()
            ->assertDontSee('221 456-7890');
    }

    public function test_an_unconfirmed_family_is_told_to_confirm_on_the_success_page(): void
    {
        $this->holder->forceFill(['email_verified_at' => null])->save();
        $submission = $this->published();

        $this->actingAs($this->holder)
            ->get(route('submissions.complete', ['token' => $submission->event_id]))
            ->assertSee('Confirmá tu e-mail para que tu aviso siga visible');
    }

    public function test_correcting_the_phone_updates_the_post_contact_and_the_account(): void
    {
        $submission = $this->published();

        $this->actingAs($this->holder)
            ->from(route('submissions.complete', ['token' => $submission->event_id]))
            ->put(route('quick-post.phone.update', ['token' => $submission->event_id]), ['contact_phone' => '11 2345 6789'])
            ->assertRedirect(route('submissions.complete', ['token' => $submission->event_id]))
            ->assertSessionHas('phone_corrected', '11 2345-6789');

        $this->assertSame('11 2345 6789', $submission->reportable->contact->refresh()->mobile);
        $this->assertSame('11 2345 6789', $this->holder->refresh()->phone);
        $this->assertSame('2214567890', $submission->refresh()->getPayload()['contact_phone']);
    }

    public function test_a_bad_number_is_refused(): void
    {
        $submission = $this->published();

        $this->actingAs($this->holder)
            ->put(route('quick-post.phone.update', ['token' => $submission->event_id]), ['contact_phone' => '45678'])
            ->assertSessionHasErrors('contact_phone');
    }

    public function test_nobody_else_corrects_the_phone(): void
    {
        $submission = $this->published();

        $this->put(route('quick-post.phone.update', ['token' => $submission->event_id]), ['contact_phone' => '1123456789'])
            ->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())
            ->put(route('quick-post.phone.update', ['token' => $submission->event_id]), ['contact_phone' => '1123456789'])
            ->assertForbidden();
    }

    public function test_a_post_still_being_processed_asks_to_wait(): void
    {
        $submission = FormSubmission::factory()->create([
            'type' => 'FD',
            'form_id' => 'quick-found-v1',
            'user_id' => $this->holder->id,
            'payload' => json_encode(['contact_phone' => '2214567890']),
        ]);

        $this->actingAs($this->holder)
            ->put(route('quick-post.phone.update', ['token' => $submission->event_id]), ['contact_phone' => '1123456789'])
            ->assertSessionHasErrors('contact_phone');

        $this->assertSame('2214567890', $this->holder->refresh()->phone);
    }

    private function published(): FormSubmission
    {
        $pet = Pet::factory()->create(['species' => Species::DOG->value]);
        $contact = Contact::factory()->create(['mobile' => '2214567890']);
        $post = FoundPet::factory()->create([
            'petable_type' => Pet::class,
            'petable_id' => $pet->id,
            'user_id' => $this->holder->id,
            'contact_id' => $contact->id,
            'status' => PostStatus::ACTIVE->value,
        ]);

        $submission = FormSubmission::factory()->create([
            'event_id' => $post->token,
            'type' => 'FD',
            'form_id' => 'quick-found-v1',
            'user_id' => $this->holder->id,
            'payload' => json_encode(['contact_phone' => '2214567890']),
        ]);
        $submission->reportable()->associate($post)->save();

        return $submission;
    }
}
