<?php

namespace Tests\Feature;

use App\Http\Controllers\SubmissionCompleteController;
use App\Models\FormSubmission;
use App\Models\User;
use App\Settings\PushSettings;
use App\Utils\Enums\FormType;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(SubmissionCompleteController::class)]
class SubmissionCompleteControllerTest extends TestCase
{
    use DatabaseTransactions;

    public function test_returns_404_for_invalid_token(): void
    {
        $response = $this->get(route('submissions.complete', ['token' => 'nonexistent-token']));

        $response->assertNotFound();
    }

    public function test_renders_quick_sighting_complete_view(): void
    {
        $formSubmission = FormSubmission::factory()->create([
            'type' => 'QS',
            'form_id' => 'quick-sighting-v1',
            'payload' => json_encode([
                'pet_species' => 'DOG',
                'pet_gender' => 'M',
                'description' => 'Perro mediano',
            ]),
        ]);

        $response = $this->get(route('submissions.complete', ['token' => $formSubmission->event_id]));

        $response->assertOk();
        $response->assertViewIs('quick-sighting.complete');
        $response->assertViewHas('formSubmission');
    }

    public function test_lost_pet_submission_is_told_the_post_is_already_published(): void
    {
        $formSubmission = FormSubmission::factory()->create([
            'type' => FormType::LOST_DOG->value,
        ]);

        $response = $this->get(route('submissions.complete', ['token' => $formSubmission->event_id]));

        $response->assertOk();
        $response->assertViewIs('submissions.payment.index');
        $response->assertSee('Tu aviso ya está publicado');
        $response->assertSee('Agendá nuestro WhatsApp Oficial');
        $response->assertDontSee('Activar Publicación');
        $response->assertDontSee('todavía no es visible');
    }

    public function test_lost_pet_submission_offers_the_extras_as_optional(): void
    {
        $formSubmission = FormSubmission::factory()->create([
            'type' => FormType::LOST_DOG->value,
        ]);

        $response = $this->get(route('submissions.complete', ['token' => $formSubmission->event_id]));

        $response->assertOk();
        $response->assertSee('Extras de tu aviso');
        $response->assertSee('desde=completado', false);
        $response->assertDontSee('más chances');
    }

    public function test_a_legacy_submission_that_picked_paid_benefits_is_not_asked_to_pay(): void
    {
        $formSubmission = FormSubmission::factory()->create([
            'type' => FormType::LOST_DOG->value,
            'payload' => json_encode([
                'pet_name' => 'Bobby',
                'contribution_features' => ['post_boost'],
            ]),
        ]);

        $response = $this->get(route('submissions.complete', ['token' => $formSubmission->event_id]));

        $response->assertOk();
        $response->assertSee('Tu aviso ya está publicado');
        $response->assertDontSee('Activar Publicación');
    }

    public function test_found_pet_submission_renders_the_complete_result_view(): void
    {
        $formSubmission = FormSubmission::factory()->create([
            'type' => FormType::FOUND_DOG->value,
        ]);

        $response = $this->get(route('submissions.complete', ['token' => $formSubmission->event_id]));

        $response->assertOk();
        $response->assertViewIs('submissions.complete.index');
        $response->assertSee('Ver Publicación de Mascota');
    }

    public function test_the_published_screens_offer_push_to_accounts_that_may_subscribe(): void
    {
        config(['webpush.vapid.public_key' => 'BPublicKeyForTests', 'webpush.vapid.private_key' => 'PrivateKeyForTests']);
        app(PushSettings::class)->fill(['enabled' => true])->save();
        $user = User::factory()->create();

        foreach ([FormType::FOUND_DOG, FormType::LOST_CAT] as $type) {
            $formSubmission = FormSubmission::factory()->create(['type' => $type->value]);

            $this->actingAs($user)
                ->get(route('submissions.complete', ['token' => $formSubmission->event_id]))
                ->assertOk()
                ->assertSee('data-push-opt-in="post-published"', false)
                ->assertSee('posible similitud para revisar');
        }

        app(PushSettings::class)->fill(['enabled' => false])->save();
        $formSubmission = FormSubmission::factory()->create(['type' => FormType::FOUND_DOG->value]);

        $this->actingAs($user)
            ->get(route('submissions.complete', ['token' => $formSubmission->event_id]))
            ->assertDontSee('data-push-opt-in', false);
    }

    public function test_the_waiting_screens_say_the_post_never_waits_on_a_payment(): void
    {
        foreach ([FormType::LOST_DOG, FormType::FOUND_CAT, FormType::SEEN_DOG] as $type) {
            $formSubmission = FormSubmission::factory()->create(['type' => $type->value]);

            $this->get(route('submissions.complete', ['token' => $formSubmission->event_id]))
                ->assertOk()
                ->assertSee('Se publica sin cargo apenas termine de procesarse. No tenés que pagar nada.')
                ->assertSee('No es un tema de pago: tu aviso no requiere pago.');
        }
    }

    public function test_lost_pet_submission_offers_calcos_for_the_neighborhood(): void
    {
        $formSubmission = FormSubmission::factory()->create([
            'type' => FormType::LOST_DOG->value,
        ]);

        $this->get(route('submissions.complete', ['token' => $formSubmission->event_id]))
            ->assertOk()
            ->assertSee('Calcos para tu barrio')
            ->assertSee(route('store.calcos.index'), false)
            ->assertSee(urlencode('Acabo de publicar una mascota perdida'), false);
    }

    public function test_found_pet_submission_offers_calcos(): void
    {
        $formSubmission = FormSubmission::factory()->create([
            'type' => FormType::FOUND_CAT->value,
        ]);

        $this->get(route('submissions.complete', ['token' => $formSubmission->event_id]))
            ->assertOk()
            ->assertSee('¿Sumás calcos?')
            ->assertSee(urlencode('Acabo de publicar una mascota encontrada'), false);
    }

    public function test_seen_pet_submission_is_not_offered_calcos(): void
    {
        $formSubmission = FormSubmission::factory()->create([
            'type' => FormType::SEEN_DOG->value,
        ]);

        $this->get(route('submissions.complete', ['token' => $formSubmission->event_id]))
            ->assertOk()
            ->assertDontSee('Ver packs de calcos');
    }

    public function test_result_view_exposes_the_tracking_code_and_polling_endpoint(): void
    {
        $formSubmission = FormSubmission::factory()->create([
            'type' => FormType::SEEN_DOG->value,
        ]);

        $response = $this->get(route('submissions.complete', ['token' => $formSubmission->event_id]));

        $response->assertOk();
        $response->assertSee($formSubmission->event_id);
        $response->assertSee('/api/submissions/check-status/'.$formSubmission->id);
    }
}
