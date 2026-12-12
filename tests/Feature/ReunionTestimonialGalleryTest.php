<?php

namespace Tests\Feature;

use App\Http\Controllers\TestimonialController;
use App\Models\ReunitedPet;
use App\Models\Testimonial;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(TestimonialController::class)]
class ReunionTestimonialGalleryTest extends TestCase
{
    use DatabaseTransactions;

    private function makeBridgedTestimonial(bool $approved): Testimonial
    {
        $reunitedPet = ReunitedPet::create([
            'token' => date('Ymd').'-RP-'.Str::random(20),
            'species' => Species::DOG->value,
            'gender' => 'male',
            'pet_name' => 'Toby',
            'reunited_at' => now(),
            'reported_at' => now(),
        ]);

        return Testimonial::create([
            'reunited_pet_id' => $reunitedPet->id,
            'person_name' => 'Familia Pérez',
            'pet_name' => 'Toby',
            'case_number' => 'MMN123',
            'rating' => 5,
            'public_message' => 'Nunca pierdan la fe, siempre vuelven.',
            'consent' => true,
            'approved' => $approved,
            'priority' => 5,
        ]);
    }

    public function test_pending_bridged_testimonial_is_not_public(): void
    {
        $this->makeBridgedTestimonial(approved: false);

        $this->get(route('testimonials.index'))
            ->assertOk()
            ->assertDontSee('Nunca pierdan la fe, siempre vuelven.');
    }

    public function test_approved_bridged_testimonial_appears_in_gallery(): void
    {
        $this->makeBridgedTestimonial(approved: true);

        $this->get(route('testimonials.index'))
            ->assertOk()
            ->assertSee('Nunca pierdan la fe, siempre vuelven.');
    }
}
