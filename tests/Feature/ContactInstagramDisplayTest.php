<?php

namespace Tests\Feature;

use App\Http\Controllers\ContactDetailsController;
use App\Models\Contact;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\User;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(ContactDetailsController::class)]
#[CoversClass(Contact::class)]
class ContactInstagramDisplayTest extends TestCase
{
    use DatabaseTransactions;

    public function test_handle_is_normalized_on_write_and_exposed_as_a_profile_url(): void
    {
        $contact = Contact::factory()->create(['instagram' => 'https://www.instagram.com/refugio.sur/']);

        $this->assertSame('refugio.sur', $contact->fresh()->instagram);
        $this->assertSame('https://instagram.com/refugio.sur', $contact->getInstagramUrl());
    }

    public function test_legacy_raw_handles_are_normalized_on_read(): void
    {
        $contact = Contact::factory()->create();
        Contact::withoutEvents(fn () => Contact::query()->whereKey($contact->id)->update(['instagram' => '@fulanito']));

        $this->assertSame('fulanito', $contact->fresh()->instagram);
    }

    public function test_card_links_the_handle_when_contact_info_may_be_shown(): void
    {
        $pet = Pet::factory()->create();
        $contact = Contact::factory()->create(['instagram' => '@fulanito']);

        $view = $this->view('pets._contact', [
            'contact' => $contact,
            'can_display' => true,
            'pet' => $pet,
            'whatsAppLink' => '#',
            'whatsAppLinkExt' => '#',
        ]);

        $view->assertSee('Instagram');
        $view->assertSee('https://instagram.com/fulanito');
        $view->assertSee('@fulanito');
        $view->assertDontSee('INSTAGRAM_PROTEGIDO');
    }

    public function test_card_hides_the_handle_behind_the_same_gate_as_phone_and_email(): void
    {
        $pet = Pet::factory()->create();
        $contact = Contact::factory()->create(['instagram' => '@fulanito']);

        $view = $this->view('pets._contact', [
            'contact' => $contact,
            'can_display' => false,
            'pet' => $pet,
            'whatsAppLink' => '#',
            'whatsAppLinkExt' => '#',
        ]);

        $view->assertSee('INSTAGRAM_PROTEGIDO');
        $view->assertDontSee('instagram.com/fulanito');
        $view->assertDontSee('@fulanito');
    }

    public function test_card_omits_the_block_when_the_contact_gave_no_handle(): void
    {
        $pet = Pet::factory()->create();
        $contact = Contact::factory()->create(['instagram' => null]);

        $view = $this->view('pets._contact', [
            'contact' => $contact,
            'can_display' => true,
            'pet' => $pet,
            'whatsAppLink' => '#',
            'whatsAppLinkExt' => '#',
        ]);

        $view->assertSee('Email');
        $view->assertDontSee('contact-instagram');
    }

    public function test_reveal_endpoint_returns_the_handle_and_its_profile_url(): void
    {
        $contact = Contact::factory()->create(['instagram' => '@fulanito']);
        $pet = Pet::factory()->create();

        LostPet::factory()->create([
            'petable_type' => Pet::class,
            'petable_id' => $pet->id,
            'contact_id' => $contact->id,
            'status' => PostStatus::ACTIVE->value,
            'privacy_level' => 1,
        ]);

        $this->actingAs(User::factory()->create())
            ->postJson(route('api.pet.contact.details', $pet), ['reason' => 'Creo haberla visto en el barrio'])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'instagram' => 'fulanito',
                'instagram_url' => 'https://instagram.com/fulanito',
            ]);
    }
}
