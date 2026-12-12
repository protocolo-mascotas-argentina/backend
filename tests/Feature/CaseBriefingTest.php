<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\CaseBriefingController;
use App\Models\Contact;
use App\Models\FoundPet;
use App\Models\Location;
use App\Models\LostPet;
use App\Models\MatchCase;
use App\Models\Pet;
use App\Models\PostCheckin;
use App\Models\User;
use App\Services\CaseBriefing\CaseBriefingBuilder;
use App\Services\CaseBriefing\CaseBriefingEntry;
use App\Utils\Enums\MatchCaseState;
use App\Utils\Enums\PostCheckinAnswer;
use App\Utils\Enums\PostStatus;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(CaseBriefingController::class)]
#[CoversClass(CaseBriefingBuilder::class)]
#[CoversClass(CaseBriefingEntry::class)]
class CaseBriefingTest extends TestCase
{
    use DatabaseTransactions;

    private function moderator(): User
    {
        $user = User::factory()->create();
        Permission::findOrCreate('manage posts');
        $user->givePermissionTo('manage posts');

        return $user;
    }

    private function lostCase(string $name, array $attributes = []): LostPet
    {
        $pet = Pet::factory()->create(['name' => $name]);

        return LostPet::factory()->create(array_merge([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'pet_name' => $name,
            'contact_id' => Contact::factory()->create(['firstname' => 'Ana', 'lastname' => 'Pérez', 'mobile' => '1155550000'])->id,
            'location_id' => Location::factory()->create(['city' => 'Quilmes', 'state' => 'Buenos Aires'])->id,
            'status' => PostStatus::ACTIVE->value,
            'lost_at' => now()->subDays(10),
            'expires_at' => now()->addDays(4),
        ], $attributes));
    }

    public function test_parse_reads_references_in_any_shape_and_rejects_other_prefixes(): void
    {
        $parsed = app(CaseBriefingBuilder::class)->parse("MMN 12, mmn-40\nMMN#7; 99 MMS 5 MMC12 hola MMN 12");

        $this->assertSame([12, 40, 7, 99], $parsed['ids']);
        $this->assertSame(['MMS5', 'MMC12', 'hola'], $parsed['unrecognized']);
    }

    public function test_guests_and_users_without_permission_are_kept_out(): void
    {
        $this->get(route('admin.case-briefing.create'))->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create())
            ->get(route('admin.case-briefing.show', ['casos' => 'MMN 1']))
            ->assertForbidden();
    }

    public function test_moderator_sees_the_form(): void
    {
        $this->actingAs($this->moderator())
            ->get(route('admin.case-briefing.create', ['casos' => 'MMN 3']))
            ->assertOk()
            ->assertSee('Informe de casos')
            ->assertSee('MMN 3');
    }

    public function test_briefing_shows_status_of_each_case_in_the_typed_order(): void
    {
        $first = $this->lostCase('Rocco', ['additional_notes' => "<b>Collar rojo</b>, muy\n miedoso."]);
        $first->petable->update(['size' => 3]);
        $second = $this->lostCase('Luna', ['additional_notes' => null, 'status' => PostStatus::REUNITED->value, 'expires_at' => now()->subDays(2)]);

        MatchCase::factory()->inState(MatchCaseState::Verifying)->create(['lost_pet_id' => $first->id]);
        PostCheckin::factory()->create([
            'post_type' => $first->getMorphClass(),
            'post_id' => $first->id,
            'pet_id' => $first->petable_id,
            'email' => 'familia@example.com',
            'sent_at' => now()->subDay(),
            'answer' => PostCheckinAnswer::StillOpen,
            'responded_at' => now(),
        ]);

        $this->actingAs($this->moderator())
            ->get(route('admin.case-briefing.show', ['casos' => "MMN {$second->petable_id}\nMMN {$first->petable_id}"]))
            ->assertOk()
            ->assertSeeInOrder(['Luna', 'Rocco'])
            ->assertSee('Reunido')
            ->assertSee('Activo')
            ->assertSee('hace 10 d')
            ->assertSee('Vence en 4 d')
            ->assertSee('Venció hace 2 d')
            ->assertSee('Quilmes, Buenos Aires')
            ->assertSee('Ana Pérez')
            ->assertSee('1155550000')
            ->assertSee(MatchCaseState::Verifying->label())
            ->assertSee(PostCheckinAnswer::StillOpen->label())
            ->assertSee('Collar rojo, muy miedoso.')
            ->assertSee('Mediano')
            ->assertSee('Sin relato.')
            ->assertSee('Hoja 1 de 1');
    }

    public function test_found_cases_show_their_coincidences_too(): void
    {
        $pet = Pet::factory()->create(['name' => 'Tobi']);
        $found = FoundPet::factory()->create([
            'petable_id' => $pet->id,
            'petable_type' => Pet::class,
            'status' => PostStatus::ACTIVE->value,
        ]);
        MatchCase::factory()->inState(MatchCaseState::ReunionPending)->create(['found_pet_id' => $found->id]);

        $this->actingAs($this->moderator())
            ->get(route('admin.case-briefing.show', ['casos' => $pet->reference()]))
            ->assertOk()
            ->assertSee('Encontrado')
            ->assertSee(MatchCaseState::ReunionPending->label())
            ->assertSee('Chequeo')
            ->assertSee('Nunca enviado');
    }

    public function test_six_cases_take_two_sheets(): void
    {
        $references = collect(range(1, 6))
            ->map(fn (int $index): string => $this->lostCase('Caso'.$index)->petable->reference())
            ->implode(', ');

        $this->actingAs($this->moderator())
            ->get(route('admin.case-briefing.show', ['casos' => $references]))
            ->assertOk()
            ->assertSee('Hoja 1 de 2')
            ->assertSee('Hoja 2 de 2');
    }

    public function test_missing_and_unrecognized_references_are_reported(): void
    {
        $case = $this->lostCase('Rocco');
        $missingId = Pet::query()->max('id') + 1000;

        $this->actingAs($this->moderator())
            ->get(route('admin.case-briefing.show', ['casos' => "MMN {$case->petable_id}, MMN {$missingId}, MMS 4"]))
            ->assertOk()
            ->assertSee("No encontramos: MMN {$missingId}.")
            ->assertSee('MMS4');
    }

    public function test_a_list_without_any_reference_goes_back_to_the_form(): void
    {
        $this->actingAs($this->moderator())
            ->get(route('admin.case-briefing.show', ['casos' => 'MMS 4 hola']))
            ->assertRedirect(route('admin.case-briefing.create', ['casos' => 'MMS 4 hola']))
            ->assertSessionHasErrors('casos');
    }

    public function test_the_list_is_required(): void
    {
        $this->actingAs($this->moderator())
            ->from(route('admin.case-briefing.create'))
            ->get(route('admin.case-briefing.show'))
            ->assertRedirect(route('admin.case-briefing.create'))
            ->assertSessionHasErrors('casos');
    }
}
