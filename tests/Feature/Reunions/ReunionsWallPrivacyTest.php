<?php

namespace Tests\Feature\Reunions;

use App\Models\Contact;
use App\Models\FoundPet;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\ReunitedPet;
use App\Models\Testimonial;
use App\Models\User;
use App\Services\Reunions\ReunionCard;
use App\Services\Reunions\ReunionWall;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

/**
 * The wall is a celebration, not a way into the case: beyond what the pet
 * profile already shows in public (the family's story and thanks), nothing
 * but the pet, the city and the timings may leave the server.
 */
#[CoversClass(ReunionWall::class)]
#[CoversClass(ReunionCard::class)]
class ReunionsWallPrivacyTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_the_wall_never_leaks_contact_address_story_or_exact_dates(): void
    {
        $owner = User::factory()->create(['name' => 'Dueña Privada', 'email' => 'duena.privada@example.com']);

        $lost = LostPet::factory()->create([
            'user_id' => $owner->id,
            'pet_name' => 'Pochoclo',
            'species' => 'D',
            'status' => PostStatus::REUNITED->value,
            'lost_at' => Carbon::parse('2026-05-03 21:15'),
            'reported_at' => Carbon::parse('2026-05-04 09:00'),
            'additional_notes' => 'Nota adicional secreta del aviso',
            'reserved_details' => 'Detalle reservado del collar',
            'reward_optin' => true,
            'reward_amount' => 987654,
            'contact_id' => Contact::factory()->create([
                'firstname' => 'Contactonombre',
                'lastname' => 'Contactoapellido',
                'email' => 'contacto.secreto@example.com',
                'mobile' => '+54 9 11 5555-0199',
            ]),
            'location_id' => Location::factory()->create([
                'city' => 'Rosario',
                'state' => 'Santa Fe',
                'street' => 'Calle Escondida',
                'number' => '4321',
                'formatted_address' => 'Calle Escondida 4321, Rosario',
                'lat' => -32.9468,
                'lng' => -60.6393,
            ]),
        ]);

        $found = FoundPet::factory()->create([
            'status' => PostStatus::REUNITED->value,
            'species' => 'D',
            'found_at' => Carbon::parse('2026-05-06'),
            'additional_notes' => 'Nota del rescatista secreta',
        ]);

        $reunion = ReunitedPet::factory()->create([
            'lost_id' => $lost->id,
            'found_id' => $found->id,
            'pet_name' => 'Pochoclo',
            'reunited_at' => Carbon::parse('2026-05-17'),
            'story' => 'Lo encontró una vecina gracias al afiche de la esquina.',
            'acknowledgements' => 'Gracias a Vecina Agradecida',
            'testimonial' => 'Testimonio sin moderar 1144440000',
            'testimonial_consent' => true,
            'source' => 'neighbor',
        ]);
        Testimonial::factory()->unapproved()->create(['reunited_pet_id' => $reunion->id, 'public_message' => 'Testimonio sin moderar 1144440000']);
        $lost->forceFill(['reunited_pet_id' => $reunion->id])->save();
        $found->forceFill(['reunited_pet_id' => $reunion->id])->save();

        $response = $this->actingAs(User::factory()->create())
            ->get(route('reunions.index'))
            ->assertOk()
            ->assertSee('Pochoclo')
            ->assertSee('Rosario, Santa Fe')
            ->assertSee('Reencuentro en mayo 2026')
            ->assertSee('Separados durante')
            ->assertSee('2 semanas')
            ->assertSee('Lo encontró una vecina gracias al afiche de la esquina.')
            ->assertSee('Gracias a Vecina Agradecida');

        foreach ([
            'Dueña Privada',
            'duena.privada@example.com',
            'Contactonombre',
            'Contactoapellido',
            'contacto.secreto@example.com',
            '5555-0199',
            'Calle Escondida',
            '4321',
            '-32.9468',
            '-60.6393',
            'Testimonio sin moderar',
            'Nota adicional secreta',
            'Detalle reservado',
            'Nota del rescatista',
            '987654',
            '987.654',
            '03/05/2026',
            '2026-05-03',
            '17/05/2026',
            '2026-05-17',
            $lost->token,
            $found->token,
            route('pet.profile', $lost->petable),
        ] as $secret) {
            $response->assertDontSee($secret, false);
        }
    }
}
