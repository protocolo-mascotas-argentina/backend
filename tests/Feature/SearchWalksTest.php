<?php

namespace Tests\Feature;

use App\Http\Controllers\SearchWalksController;
use App\Http\Controllers\SearchWalksOptinController;
use App\Http\Requests\UpdateSearchWalksOptinRequest;
use App\Models\FoundPet;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use App\Models\User;
use App\Services\LocalNetwork\FindNetworkCandidates;
use App\Services\LocalNetwork\SuggestNetworkParticipants;
use App\Traits\HasSearchWalksOptin;
use App\Utils\Enums\PostStatus;
use App\View\Components\Pet\V2\OwnerTools;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(SearchWalksController::class)]
#[CoversClass(SearchWalksOptinController::class)]
#[CoversClass(UpdateSearchWalksOptinRequest::class)]
#[CoversClass(HasSearchWalksOptin::class)]
#[CoversClass(OwnerTools::class)]
#[CoversClass(FindNetworkCandidates::class)]
#[CoversClass(SuggestNetworkParticipants::class)]
class SearchWalksTest extends TestCase
{
    use DatabaseTransactions;

    /**
     * An unpaid lost post renders the checkout instead of the owner tools.
     *
     * @var array<string, mixed>
     */
    private const array LIVE_PAID_POST = ['expires_at' => '2099-01-01 00:00:00'];

    /** Ushuaia: far from every factory default, so no stray rows fall inside the radius. */
    private const float LAT = -54.8019;

    private const float LNG = -68.3030;

    public function test_the_landing_is_public_and_tells_the_whole_story(): void
    {
        config()->set('biz.whatsapp_support_phone', '5491100000000');

        $this->get(route('search-walks.index'))
            ->assertOk()
            ->assertSee('Necesitamos cambiar')
            ->assertSee('la forma en que buscamos.')
            ->assertSee('Buscar en la calle, juntos.')
            ->assertSee('el mundo real')
            ->assertSee('caminatas que cubren bien una zona')
            ->assertSee('Muchas de las mascotas que no aparecen por publicaciones son vistas en la calle.')
            ->assertSee('Un recorrido, muchas mascotas')
            ->assertSee('El punto de encuentro, siempre en un lugar público.')
            ->assertSee('¿Querés que te tengamos en cuenta para las caminatas de tu zona?')
            ->assertSee(route('lost-dogs.create'), false)
            ->assertSee(route('found-cats.create'), false)
            ->assertSee('wa.me/5491100000000', false)
            ->assertSee('Ingresá para sumarte')
            ->assertSee(route('search-walks.volunteer.join'), false);
    }

    public function test_without_a_support_phone_the_whatsapp_link_is_hidden(): void
    {
        config()->set('biz.whatsapp_support_phone', '');

        $this->get(route('search-walks.index'))
            ->assertOk()
            ->assertDontSee('wa.me/', false)
            ->assertSee('Ingresá para sumarte');
    }

    public function test_an_owner_gets_a_switch_for_each_active_lost_or_found_post(): void
    {
        $owner = User::factory()->create();
        $lost = $this->ownedPost(LostPet::class, $owner, name: 'Toby');
        $found = $this->ownedPost(FoundPet::class, $owner, ['search_walks_opted_in_at' => now()], name: 'Mora');
        $closed = $this->ownedPost(LostPet::class, $owner, ['status' => PostStatus::REUNITED->value], name: 'Pancho');
        $sighting = $this->ownedPost(SeenPet::class, $owner, name: 'Avistado');

        $this->actingAs($owner)
            ->get(route('search-walks.index'))
            ->assertOk()
            ->assertSee('Toby')
            ->assertSee('Mora')
            ->assertSee(route('pet.search-walks.update', $lost), false)
            ->assertSee(route('pet.search-walks.update', $found), false)
            ->assertSee('✓ Anotado · dejar')
            ->assertDontSee(route('pet.search-walks.update', $closed), false)
            ->assertDontSee(route('pet.search-walks.update', $sighting), false)
            ->assertDontSee('Tengo una en tránsito');
    }

    public function test_an_owner_joins_and_leaves_and_each_change_is_logged(): void
    {
        foreach ([LostPet::class, FoundPet::class] as $model) {
            $owner = User::factory()->create();
            $pet = $this->ownedPost($model, $owner);
            $post = $pet->getCasePost();

            $this->actingAs($owner)
                ->from(route('search-walks.index'))
                ->post(route('pet.search-walks.update', $pet), ['opted_in' => 1])
                ->assertRedirect(route('search-walks.index'))
                ->assertSessionHas('search_walks');

            $this->assertTrue($post->refresh()->wantsSearchWalks(), "{$model} did not join.");
            $this->assertDatabaseHas('activity_log', [
                'subject_type' => $model,
                'subject_id' => $post->id,
                'causer_id' => $owner->id,
                'description' => 'se sumó a las caminatas solidarias',
            ]);

            $this->actingAs($owner)->post(route('pet.search-walks.update', $pet), ['opted_in' => 0])->assertRedirect();

            $this->assertFalse($post->refresh()->wantsSearchWalks(), "{$model} did not leave.");
        }
    }

    public function test_joining_twice_keeps_the_first_date(): void
    {
        $owner = User::factory()->create();
        $joinedAt = now()->subWeek()->startOfSecond();
        $pet = $this->ownedPost(LostPet::class, $owner, ['search_walks_opted_in_at' => $joinedAt]);

        $this->actingAs($owner)->post(route('pet.search-walks.update', $pet), ['opted_in' => 1])->assertRedirect();

        $this->assertTrue($pet->lostPet->refresh()->search_walks_opted_in_at->equalTo($joinedAt));
    }

    public function test_only_the_owner_or_moderators_decide(): void
    {
        $owner = User::factory()->create();
        $pet = $this->ownedPost(LostPet::class, $owner);

        $this->post(route('pet.search-walks.update', $pet), ['opted_in' => 1])->assertForbidden();
        $this->actingAs(User::factory()->create())
            ->post(route('pet.search-walks.update', $pet), ['opted_in' => 1])
            ->assertForbidden();

        $this->assertFalse($pet->lostPet->refresh()->wantsSearchWalks());

        $moderator = User::factory()->create();
        Permission::findOrCreate('manage posts');
        $moderator->givePermissionTo('manage posts');

        $this->actingAs($moderator)->post(route('pet.search-walks.update', $pet), ['opted_in' => 1])->assertRedirect();

        $this->assertTrue($pet->lostPet->refresh()->wantsSearchWalks());
    }

    public function test_sightings_and_closed_cases_cannot_join(): void
    {
        $owner = User::factory()->create();
        $sighting = $this->ownedPost(SeenPet::class, $owner);
        $reunited = $this->ownedPost(LostPet::class, $owner, ['status' => PostStatus::REUNITED->value]);

        $this->actingAs($owner)->post(route('pet.search-walks.update', $sighting), ['opted_in' => 1])->assertForbidden();
        $this->actingAs($owner)->post(route('pet.search-walks.update', $reunited), ['opted_in' => 1])->assertForbidden();
    }

    public function test_the_choice_is_required(): void
    {
        $owner = User::factory()->create();
        $pet = $this->ownedPost(LostPet::class, $owner);

        $this->actingAs($owner)
            ->post(route('pet.search-walks.update', $pet), ['opted_in' => 'quizás'])
            ->assertSessionHasErrors('opted_in');
    }

    public function test_the_owner_sees_the_switch_on_the_post(): void
    {
        $owner = User::factory()->create();
        $pet = $this->ownedPost(LostPet::class, $owner, self::LIVE_PAID_POST);

        $this->actingAs($owner)
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertSee('Caminatas solidarias')
            ->assertSee('Sumarme a las caminatas')
            ->assertSee(route('pet.search-walks.update', $pet), false);

        $pet->lostPet->update(['search_walks_opted_in_at' => now()]);

        $this->actingAs($owner)
            ->get(route('pet.profile', $pet))
            ->assertSee('Te tenemos en cuenta para las caminatas de tu zona')
            ->assertSee('Ya no quiero participar');
    }

    public function test_strangers_dont_see_the_switch_on_the_post(): void
    {
        $pet = $this->ownedPost(LostPet::class, User::factory()->create(), self::LIVE_PAID_POST);

        $this->actingAs(User::factory()->create())
            ->get(route('pet.profile', $pet))
            ->assertOk()
            ->assertDontSee(route('pet.search-walks.update', $pet), false);
    }

    public function test_lost_and_found_forms_offer_the_switch_off_by_default(): void
    {
        $owner = User::factory()->create();

        foreach (['lost-dogs.create', 'lost-cats.create', 'found-dogs.create', 'found-cats.create'] as $form) {
            $this->actingAs($owner)
                ->get(route($form))
                ->assertOk()
                ->assertSee('name="search_walks_optin" value="1" class="dui-toggle dui-toggle-success mt-1 shrink-0" >', false)
                ->assertSee('Sumame a las caminatas solidarias de mi zona')
                ->assertSee(route('search-walks.index'), false);
        }

        $this->actingAs($owner)->get(route('seen-dogs.create'))->assertOk()->assertDontSee('name="search_walks_optin"', false);
    }

    public function test_network_candidates_flag_and_lead_with_who_wants_to_walk(): void
    {
        $quiet = $this->nearbyCase(LostPet::class);
        $walker = $this->nearbyCase(FoundPet::class, ['search_walks_opted_in_at' => now()]);

        $candidates = app(FindNetworkCandidates::class)->handle(self::LAT, self::LNG, 3);

        $this->assertSame([$walker->user_id, $quiet->user_id], $candidates->pluck('user_id')->all());
        $this->assertTrue($candidates->first()['wants_search_walks']);
        $this->assertTrue($candidates->first()['posts'][0]['wants_search_walks']);
        $this->assertFalse($candidates->last()['wants_search_walks']);
    }

    public function test_suggested_families_flag_and_lead_with_who_wants_to_walk(): void
    {
        $quiet = $this->nearbyCase(LostPet::class);
        $walker = $this->nearbyCase(LostPet::class, ['search_walks_opted_in_at' => now()], offset: 0.01);
        $this->nearbyCase(LostPet::class, ['search_walks_opted_in_at' => now(), 'status' => PostStatus::REUNITED->value]);

        $beneficiaries = app(SuggestNetworkParticipants::class)->handle(self::LAT, self::LNG, 3)['beneficiaries'];

        $this->assertSame([$walker->user_id, $quiet->user_id], $beneficiaries->pluck('user_id')->all());
        $this->assertTrue($beneficiaries->first()['wants_search_walks']);
        $this->assertFalse($beneficiaries->last()['wants_search_walks']);
    }

    /**
     * @param  class-string<LostPet|FoundPet|SeenPet>  $model
     * @param  array<string, mixed>  $attributes
     */
    private function ownedPost(string $model, User $owner, array $attributes = [], string $name = 'Toby'): Pet
    {
        $pet = Pet::factory()->create(['name' => $name]);

        $model::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'status' => PostStatus::ACTIVE->value,
            'user_id' => $owner->id,
            ...$attributes,
        ]);

        return $pet->refresh();
    }

    /**
     * @param  class-string<LostPet|FoundPet>  $model
     * @param  array<string, mixed>  $attributes
     */
    private function nearbyCase(string $model, array $attributes = [], float $offset = 0.001): LostPet|FoundPet
    {
        return $model::factory()->create([
            'user_id' => User::factory()->create()->id,
            'location_id' => Location::factory()->create(['lat' => self::LAT + $offset, 'lng' => self::LNG + $offset, 'zone' => 'Centro', 'city' => 'Ushuaia'])->id,
            'status' => PostStatus::ACTIVE->value,
            ...$attributes,
        ]);
    }
}
