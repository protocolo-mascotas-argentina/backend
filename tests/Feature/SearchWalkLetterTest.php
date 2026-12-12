<?php

namespace Tests\Feature;

use App\Actions\GeoCodeAddressString;
use App\Http\Controllers\SearchWalkLetterController;
use App\Http\Controllers\SearchWalksController;
use App\Http\Controllers\SearchWalkVolunteerController;
use App\Http\Requests\SearchWalkLetterRequest;
use App\Models\FoundPet;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use App\Models\User;
use App\Services\SearchWalks\SearchWalkLetter;
use App\Services\SearchWalks\SearchWalkRoster;
use App\Utils\Enums\PostStatus;
use App\View\Components\Pet\V2\OwnerTools;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Activitylog\Models\Activity;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(SearchWalkLetterController::class)]
#[CoversClass(SearchWalkLetterRequest::class)]
#[CoversClass(SearchWalkLetter::class)]
#[CoversClass(SearchWalkRoster::class)]
#[CoversClass(SearchWalksController::class)]
#[CoversClass(SearchWalkVolunteerController::class)]
#[CoversClass(OwnerTools::class)]
class SearchWalkLetterTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * An unpaid lost post renders the checkout instead of the owner tools.
     *
     * @var array<string, mixed>
     */
    private const array LIVE_PAID_POST = ['expires_at' => '2099-01-01 00:00:00'];

    private const string BARRIO = 'Barrio Caminante';

    public function test_the_owner_checks_the_zone_suggested_from_the_post(): void
    {
        $owner = User::factory()->create();
        $pet = $this->walkingPost(LostPet::class, $owner);

        $this->actingAs($owner)
            ->get(route('pet.search-walks.letter', $pet))
            ->assertOk()
            ->assertSee('Carta para tu zona')
            ->assertSee('value="'.self::BARRIO.'"', false)
            ->assertSee($pet->reference())
            ->assertSee('90 días')
            ->assertSee(route('pet.search-walks.letter.download', $pet), false);
    }

    public function test_a_post_without_a_zone_offers_an_empty_field(): void
    {
        $owner = User::factory()->create();
        $pet = $this->walkingPost(LostPet::class, $owner, ['zone' => '', 'city' => '']);

        $this->actingAs($owner)
            ->get(route('pet.search-walks.letter', $pet))
            ->assertOk()
            ->assertSee('id="zona" name="zona" type="text" maxlength="60" value=""', false);
    }

    public function test_lost_and_found_owners_download_the_letter_and_it_is_logged(): void
    {
        foreach ([LostPet::class, FoundPet::class] as $model) {
            $owner = User::factory()->create();
            $pet = $this->walkingPost($model, $owner);

            $response = $this->actingAs($owner)
                ->get(route('pet.search-walks.letter.download', ['pet' => $pet, 'zona' => 'Villa Crespo']))
                ->assertOk()
                ->assertDownload('mision-mascota-caminatas-solidarias.pdf');

            $pdf = (string) $response->getContent();
            $this->assertStringStartsWith('%PDF', $pdf, "{$model} did not get a PDF.");
            $this->assertSame(1, preg_match_all('#/Type\s*/Page[^s]#', $pdf), 'The letter must fit on one sheet.');
            $this->assertTrue(Activity::query()
                ->where('causer_id', $owner->id)
                ->where('subject_id', $pet->id)
                ->where('description', 'descargó la carta de caminatas solidarias')
                ->where('properties->zone', 'Villa Crespo')
                ->exists(), "{$model} download was not logged.");
        }
    }

    public function test_the_letter_speaks_for_the_zone_with_blanks_thanks_and_dates(): void
    {
        $this->travelTo('2026-11-26 10:00:00');
        $pet = $this->walkingPost(LostPet::class, User::factory()->create());

        $data = app(SearchWalkLetter::class)->viewData($pet, '  Villa Crespo ');
        $html = view('search-walks.letter-pdf', $data)->render();

        $this->assertSame('Villa Crespo', $data['zone']);
        $this->assertSame(6, $data['rows']);
        $this->assertSame('2027-02-24', $data['validUntil']->toDateString());
        $this->assertStringContainsString('ref='.$pet->referenceCompact(), $data['landingUrl']);
        $this->assertStringEndsWith('#sumarte', $data['landingUrl']);
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $data['qr']);
        $this->assertStringStartsWith('data:image/png;base64,', $data['logo']);

        $this->assertStringContainsString('¿Buscás a tu mascota?', $html);
        $this->assertStringContainsString('¡Nosotros también!', $html);
        $this->assertStringContainsString('Zona: Villa Crespo', $html);
        $this->assertStringContainsString('Ya estamos buscando:', $html);
        $this->assertSame(2, substr_count($html, 'Código MMN'), 'Expected two name and code columns.');
        $this->assertStringContainsString('el número de caso de su publicación', $html);
        $this->assertStringNotContainsString('MMN / MMC', $html);
        $this->assertSame(6, substr_count($html, '<tr><td></td><td></td><td class="gap"></td><td></td><td></td></tr>'));
        $this->assertStringContainsString('¡Gracias por dejarnos pegar esta carta!', $html);
        $this->assertStringContainsString('Comercio', $html);
        $this->assertStringContainsString('Firma', $html);
        $this->assertStringContainsString('Impresa el 26/11/2026 · Válida hasta el 24/02/2027', $html);
        $this->assertStringContainsString(preg_replace('#^https?://(www\.)?#', '', route('search-walks.index')), $html);
        $this->assertStringNotContainsString((string) $pet->name, $html);
        $this->assertStringNotContainsString($pet->reference(), $html);
    }

    public function test_a_blank_zone_prints_a_letter_without_one(): void
    {
        $pet = $this->walkingPost(LostPet::class, User::factory()->create());

        $data = app(SearchWalkLetter::class)->viewData($pet, '   ');

        $this->assertNull($data['zone']);
        $this->assertStringNotContainsString('Zona:', view('search-walks.letter-pdf', $data)->render());
    }

    public function test_the_validity_follows_the_config(): void
    {
        config()->set('biz.search_walks.letter_days', 30);
        $this->travelTo('2026-11-26 10:00:00');

        $data = app(SearchWalkLetter::class)->viewData($this->walkingPost(LostPet::class, User::factory()->create()), null);

        $this->assertSame('2026-12-26', $data['validUntil']->toDateString());
    }

    public function test_only_posts_counted_in_for_the_walks_print_it(): void
    {
        $owner = User::factory()->create();
        $notIn = $this->walkingPost(LostPet::class, $owner, attributes: ['search_walks_opted_in_at' => null]);
        $closed = $this->walkingPost(LostPet::class, $owner, attributes: ['status' => PostStatus::REUNITED->value]);
        $sighting = $this->walkingPost(SeenPet::class, $owner);

        foreach ([$notIn, $closed, $sighting] as $pet) {
            $this->actingAs($owner)->get(route('pet.search-walks.letter', $pet))->assertForbidden();
            $this->actingAs($owner)->get(route('pet.search-walks.letter.download', $pet))->assertForbidden();
        }
    }

    public function test_only_the_owner_or_moderators_print_it(): void
    {
        $pet = $this->walkingPost(LostPet::class, User::factory()->create());

        $this->get(route('pet.search-walks.letter', $pet))->assertForbidden();
        $this->actingAs(User::factory()->create())->get(route('pet.search-walks.letter', $pet))->assertForbidden();

        $moderator = User::factory()->create();
        Permission::findOrCreate('manage posts');
        $moderator->givePermissionTo('manage posts');

        $this->actingAs($moderator)->get(route('pet.search-walks.letter', $pet))->assertOk();
    }

    public function test_the_zone_is_capped(): void
    {
        $owner = User::factory()->create();
        $pet = $this->walkingPost(LostPet::class, $owner);

        $this->actingAs($owner)
            ->from(route('pet.search-walks.letter', $pet))
            ->get(route('pet.search-walks.letter.download', ['pet' => $pet, 'zona' => str_repeat('a', 61)]))
            ->assertRedirect(route('pet.search-walks.letter', $pet))
            ->assertSessionHasErrors('zona');
    }

    public function test_a_neighbour_who_scanned_a_letter_is_credited_to_it_once(): void
    {
        $this->mock(GeoCodeAddressString::class, fn (MockInterface $mock) => $mock->shouldReceive('execute')->andReturn(null));
        $pet = $this->walkingPost(LostPet::class, User::factory()->create());
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('search-walks.index', ['ref' => $pet->referenceCompact()]))
            ->assertOk()
            ->assertSessionHas(SearchWalkLetter::REF_SESSION_KEY, $pet->referenceCompact());

        $this->actingAs($user)
            ->post(route('search-walks.volunteer.store'), ['zone' => 'Villa Crespo', 'city' => 'CABA'])
            ->assertSessionMissing(SearchWalkLetter::REF_SESSION_KEY);

        $joined = Activity::query()->where('causer_id', $user->id)->where('description', 'se sumó como vecino a las caminatas solidarias')->firstOrFail();
        $this->assertSame($pet->referenceCompact(), $joined->properties['letter_ref']);
    }

    public function test_a_neighbour_without_a_letter_joins_with_no_credit(): void
    {
        $this->mock(GeoCodeAddressString::class, fn (MockInterface $mock) => $mock->shouldReceive('execute')->andReturn(null));
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('search-walks.volunteer.store'), ['zone' => 'Villa Crespo', 'city' => 'CABA']);

        $joined = Activity::query()->where('causer_id', $user->id)->where('description', 'se sumó como vecino a las caminatas solidarias')->firstOrFail();
        $this->assertArrayNotHasKey('letter_ref', $joined->properties->all());
    }

    public function test_a_reference_that_does_not_parse_is_ignored(): void
    {
        $this->get(route('search-walks.index', ['ref' => 'hola']))->assertOk()->assertSessionMissing(SearchWalkLetter::REF_SESSION_KEY);
        $this->get(route('search-walks.index', ['ref' => ['MMN1']]))->assertOk()->assertSessionMissing(SearchWalkLetter::REF_SESSION_KEY);
    }

    public function test_the_owner_finds_the_letter_on_the_post_once_counted_in(): void
    {
        $owner = User::factory()->create();
        $pet = $this->walkingPost(LostPet::class, $owner, attributes: ['search_walks_opted_in_at' => null, ...self::LIVE_PAID_POST]);

        $this->actingAs($owner)
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertDontSee(route('pet.search-walks.letter', $pet), false)
            ->assertSee('Al sumarte vas a poder imprimir una carta');

        $pet->lostPet->update(['search_walks_opted_in_at' => now()]);

        $this->actingAs($owner)
            ->get(route('pet.profile', $pet))
            ->assertSee('Carta caminatas')
            ->assertSee('imprimí la carta de caminatas')
            ->assertSee(route('pet.search-walks.letter', $pet), false);
    }

    public function test_strangers_dont_see_the_letter_on_the_post(): void
    {
        $pet = $this->walkingPost(LostPet::class, User::factory()->create(), attributes: self::LIVE_PAID_POST);

        $this->actingAs(User::factory()->create())
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertDontSee(route('pet.search-walks.letter', $pet), false);
    }

    /**
     * An active post counted in for the walks, placed in a barrio the zone catalog does not know.
     *
     * @param  class-string<LostPet|FoundPet|SeenPet>  $model
     * @param  array<string, mixed>  $place
     * @param  array<string, mixed>  $attributes
     */
    private function walkingPost(string $model, User $owner, array $place = [], array $attributes = []): Pet
    {
        $pet = Pet::factory()->create(['name' => 'Toby Caminante']);

        $model::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'status' => PostStatus::ACTIVE->value,
            'user_id' => $owner->id,
            'location_id' => Location::factory()->create(['zone' => self::BARRIO, 'city' => 'Ciudad Inventada', ...$place])->id,
            ...($model === SeenPet::class ? [] : ['search_walks_opted_in_at' => now()]),
            ...$attributes,
        ]);

        return $pet->refresh();
    }
}
