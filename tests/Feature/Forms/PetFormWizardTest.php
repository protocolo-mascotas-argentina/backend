<?php

namespace Tests\Feature\Forms;

use App\Http\Controllers\FoundDogsController;
use App\Http\Controllers\LostDogsController;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(LostDogsController::class)]
#[CoversClass(FoundDogsController::class)]
class PetFormWizardTest extends TestCase
{
    use RefreshDatabase;

    private const STEPS = ['fotos', 'mascota', 'lugar', 'contacto', 'revisar'];

    protected function setUp(): void
    {
        parent::setUp();

        // The forms live behind auth+verified now.
        $this->actingAs(User::factory()->create());
    }

    public function test_the_wizard_clocks_each_step_and_ships_it_with_the_form(): void
    {
        $response = $this->get(route('lost-dogs.create'));

        $response->assertSee('recordStepTime()', false);
        $response->assertSee("field.name = 'step_timings';", false);
        $response->assertSee('this.stepTimingsField().value = JSON.stringify(this.stepSeconds);', false);
    }

    private function assertHasWizardSteps(TestResponse $response): void
    {
        foreach (self::STEPS as $step) {
            $response->assertSee('data-step="'.$step.'"', false);
        }

        $response->assertSee('petFormWizard(', false);
        $response->assertSee('id="submitForm"', false);
    }

    public function test_the_lost_form_is_a_five_step_wizard(): void
    {
        $response = $this->get(route('lost-dogs.create'));

        $response->assertOk();
        $this->assertHasWizardSteps($response);
        $response->assertSee('Revisá y publicá');
    }

    public function test_the_found_form_is_a_five_step_wizard(): void
    {
        $response = $this->get(route('found-dogs.create'));

        $response->assertOk();
        $this->assertHasWizardSteps($response);
    }

    /**
     * The wizard must not become a nicer way to submit an invalid form: every
     * field the server requires still has to be on a step.
     */
    public function test_the_lost_form_still_carries_every_field_the_server_requires(): void
    {
        $response = $this->get(route('lost-dogs.create'));

        foreach ([
            'uploaded_photos[]',
            'pet_name',
            'pet_gender',
            'pet_age_estimate',
            'day',
            'month',
            'year',
            'location_state',
            'location_city',
            'location_zone',
            'contact_name',
            'contact_phone',
            'contact_phone_confirmation',
            'contact_email',
            'contact_email_confirmation',
            'event_id',
        ] as $field) {
            $response->assertSee('name="'.$field.'"', false);
        }
    }

    public function test_the_found_form_still_carries_every_field_the_server_requires(): void
    {
        $response = $this->get(route('found-dogs.create'));

        foreach ([
            'uploaded_photos[]',
            'pet_gender',
            'pet_age_estimate',
            'day',
            'month',
            'year',
            'location_state',
            'location_city',
            'location_zone',
            'contact_name',
            'contact_phone',
            'contact_email',
            'event_id',
        ] as $field) {
            $response->assertSee('name="'.$field.'"', false);
        }
    }

    public function test_each_step_gates_on_what_that_step_must_have(): void
    {
        $response = $this->get(route('lost-dogs.create'));

        $response->assertSee("rule: 'photos'", false);
        $response->assertSee("field: 'pet_gender', rule: 'required'", false);
        $response->assertSee("field: 'location_zone', rule: 'required'", false);
        $response->assertSee("field: 'contact_email_confirmation', rule: 'match'", false);
    }

    public function test_the_found_form_accepts_a_phone_or_an_email(): void
    {
        $response = $this->get(route('found-dogs.create'));

        $response->assertSee("field: 'contact_phone', rule: 'either', other: 'contact_email'", false);
    }

    public function test_the_last_step_reviews_the_answers_before_publishing(): void
    {
        $response = $this->get(route('lost-dogs.create'));

        $response->assertSee('x-for="item in summary"', false);
        $response->assertSee('@click="go(item.step)"', false);
    }

    public function test_neither_form_asks_for_a_contribution_before_publishing(): void
    {
        $this->get(route('lost-dogs.create'))
            ->assertDontSee('contribution_features', false)
            ->assertSee('Publicar tu aviso no tiene costo.');
        $this->get(route('found-dogs.create'))->assertDontSee('contribution_features', false);
    }

    public function test_the_draft_is_kept_in_the_browser_and_can_be_discarded(): void
    {
        $response = $this->get(route('lost-dogs.create'));

        $response->assertSee('mmn-form-draft:', false);
        $response->assertSee('Empezar de nuevo');
    }

    /**
     * The form binds x-on:submit.prevent, so a wizard that fails to boot used
     * to swallow the click and the page did nothing at all — the production
     * bug. Submitting must not depend on Alpine being alive.
     */
    public function test_a_form_whose_wizard_never_boots_still_submits(): void
    {
        $response = $this->get(route('lost-dogs.create'));

        $response->assertSee('window.mmnSubmitPetForm', false);
        $response->assertSee("form.dataset.wizardAlive === '1'", false);
        $response->assertSee('class="pet-wizard', false);
    }

    /**
     * A `required` control inside a collapsed optional block makes the browser
     * refuse to submit and then fail to focus it ("The invalid form control
     * with name='collar' is not focusable"), so the submit event never fires
     * and the button looks dead. Step gating plus the server rules cover us.
     */
    public function test_native_validation_cannot_block_a_hidden_optional_field(): void
    {
        foreach (['lost-dogs.create', 'found-dogs.create'] as $route) {
            $response = $this->get(route($route));

            $response->assertSee('novalidate', false);
        }
    }

    /**
     * The collar answer is what ties a pet to its family fastest, so both
     * public wizards now demand it. The `novalidate` above is what keeps the
     * chapita select safe to mark required while it sits hidden: the browser
     * never runs native validation on these forms, and the partial strips the
     * attribute anyway whenever the block is not shown.
     */
    public function test_the_accessory_questions_are_presented_as_mandatory(): void
    {
        foreach (['lost-dogs.create', 'found-dogs.create'] as $route) {
            $html = $this->get(route($route))->getContent();

            foreach (['collar', 'idtag'] as $name) {
                $select = substr($html, (int) strpos($html, 'name="'.$name.'"'));
                $this->assertStringContainsString('required', substr($select, 0, (int) strpos($select, '</select>')));
            }
        }
    }

    /**
     * A chapita hangs from a collar: with no collar answered yet there is
     * nothing to ask about, so the whole block starts hidden.
     */
    public function test_the_chapita_block_starts_hidden(): void
    {
        $html = $this->get(route('lost-dogs.create'))->getContent();

        $this->assertStringContainsString('id="idtag_block" style="display: none"', $html);
        $this->assertStringContainsString('id="collar_details" style="display: none"', $html);
    }

    /**
     * Who is publishing, what is about to be published and that it is free
     * used to be three stacked alert boxes. They are one quiet line now, and
     * that line still has to name the thing being published.
     */
    public function test_the_context_line_names_what_is_about_to_be_published(): void
    {
        foreach (['found-dogs.create', 'found-cats.create'] as $route) {
            $html = $this->get(route($route))->getContent();

            $bar = substr($html, (int) strpos($html, 'Publicás como'));
            $bar = substr($bar, 0, (int) strpos($bar, '</div>'));

            $this->assertStringContainsString('encontrado y retenido', $bar);
            $this->assertStringContainsString('Publicar es sin cargo.', $bar);
        }
    }

    /**
     * The step list told its three states apart by fading the unreached ones
     * down to gray-400 on white (2.5:1) and gray-600 on gray-800 (1.9:1). Hue
     * carries the distinction now so every label stays legible.
     */
    public function test_every_step_label_stays_legible(): void
    {
        $html = $this->get(route('found-dogs.create'))->getContent();

        $this->assertStringNotContainsString('text-gray-400 dark:text-gray-600', $html);
        $this->assertStringContainsString("'text-gray-500 dark:text-gray-400'", $html);
        $this->assertStringContainsString('text-indigo-600 hover:text-indigo-800', $html);
    }

    public function test_the_wizard_registers_even_if_alpine_already_started(): void
    {
        $this->get(route('lost-dogs.create'))
            ->assertSee('if (window.Alpine && window.Alpine.version) {', false);
    }

    public function test_publishing_narrates_its_progress_and_says_when_it_is_done(): void
    {
        $response = $this->get(route('lost-dogs.create'));

        $response->assertSee('Enviando los datos del aviso...');
        $response->assertSee('Casi listo, publicando el aviso...');
        $response->assertSee('dui-loading dui-loading-spinner', false);
        $response->assertSee("submitState === 'done'", false);
    }

    /**
     * The photo rules decide whether a post is usable, so they must be readable
     * without opening anything.
     */
    public function test_the_photo_rules_are_always_visible_on_both_forms(): void
    {
        foreach (['lost-dogs.create', 'found-dogs.create'] as $route) {
            $response = $this->get(route($route));

            $response->assertSee('Reglas de las fotos');
            $response->assertSee('Mínimo '.config('biz.form_photos.min').' fotos y máximo '.config('biz.form_photos.max').'.', false);
            $response->assertSee('Formato JPG, PNG o WEBP, hasta '.config('biz.form_photos.max_size_mb').'MB cada una.', false);
            $response->assertSee('Un solo animal por foto, enfocado y con buena luz.', false);
            $response->assertSee('Sin rostros de personas ni datos de contacto a la vista.', false);
            $response->assertSee(route('help.photo-guidelines'), false);

            // Not tucked inside the collapsible "Consejos" block any more.
            $response->assertDontSee('Cómo tienen que ser las fotos');
        }
    }

    public function test_the_photos_step_gates_on_the_minimum_number_of_photos(): void
    {
        foreach (['lost-dogs.create', 'found-dogs.create'] as $route) {
            $response = $this->get(route($route));

            $response->assertSee("{ rule: 'photos', min: ".config('biz.form_photos.min'), false);
            $response->assertSee('Subí al menos '.config('biz.form_photos.min').' fotos', false);
        }
    }

    public function test_optional_blocks_start_collapsed_so_the_step_reads_short(): void
    {
        $response = $this->get(route('lost-dogs.create'));

        $response->assertSee('Detalles reservados');
        $response->assertSee('Opcional');
        $response->assertSee('x-data="{ open: false }"', false);
    }

    /**
     * daisyUI's checkbox collapse stretches its hidden input over the whole
     * component, so clicks inside an expanded block hit the toggle instead of
     * the field. Optional blocks must not use it.
     */
    public function test_optional_blocks_do_not_overlay_their_own_fields(): void
    {
        $this->get(route('lost-dogs.create'))->assertDontSee('dui-collapse', false);
        $this->get(route('found-dogs.create'))->assertDontSee('dui-collapse', false);
    }
}
