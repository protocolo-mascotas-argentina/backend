<?php

namespace Tests\Feature\ReviewLists;

use App\Http\Controllers\Admin\ReviewListEntriesController;
use App\Http\Controllers\Admin\ReviewListRecipientsController;
use App\Http\Controllers\Admin\ReviewListsController;
use App\Mail\ReviewListSent;
use App\Models\Contact;
use App\Models\ReviewList;
use App\Models\ReviewListRecipient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\Feature\ReviewLists\Concerns\BuildsReviewLists;
use Tests\TestCase;

#[CoversClass(ReviewListsController::class)]
#[CoversClass(ReviewListEntriesController::class)]
#[CoversClass(ReviewListRecipientsController::class)]
class ReviewListAdminTest extends TestCase
{
    use BuildsReviewLists;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        Storage::fake('public');
    }

    public function test_the_workbench_is_closed_without_the_permission(): void
    {
        $this->curator();

        $this->actingAs(User::factory()->create())
            ->get(route('admin.review-lists.index'))
            ->assertForbidden();
    }

    public function test_a_curator_creates_a_list_with_pasted_pairs(): void
    {
        $comparison = $this->comparison();
        $sighting = $this->sighting();
        $curator = $this->curator();

        $response = $this->actingAs($curator)->post(route('admin.review-lists.store'), [
            'title' => 'Para Firulais',
            'pairs' => "{$comparison->reference()}\n{$sighting->reference()}\nMMS 999999",
            'expiry_days' => 10,
        ]);

        $reviewList = ReviewList::query()->firstOrFail();

        $response->assertRedirect(route('admin.review-lists.show', $reviewList))
            ->assertSessionHas('pair_errors', fn (array $errors): bool => count($errors) === 1);

        $this->assertSame(2, $reviewList->entries()->count());
        $this->assertSame($curator->id, $reviewList->created_by_user_id);
        $this->assertTrue($reviewList->expires_at->between(now()->addDays(9), now()->addDays(11)));
    }

    public function test_the_expiry_cannot_go_past_the_maximum(): void
    {
        $this->actingAs($this->curator())
            ->post(route('admin.review-lists.store'), ['title' => 'Larga', 'expiry_days' => 90])
            ->assertSessionHasErrors('expiry_days');
    }

    public function test_two_pet_references_pair_a_lost_post_with_a_found_one_never_scored(): void
    {
        $lost = $this->lostPost();
        $found = $this->foundPost();

        $this->actingAs($this->curator())->post(route('admin.review-lists.store'), [
            'title' => 'Manual',
            'pairs' => "{$found->petable->reference()} + {$lost->petable->reference()}",
        ]);

        $entry = ReviewList::query()->firstOrFail()->entries()->with('pairable')->firstOrFail();

        $this->assertSame($lost->id, $entry->pairable->lost_pet_id);
        $this->assertSame($found->id, $entry->pairable->found_pet_id);
    }

    public function test_the_add_to_list_button_can_start_a_new_list(): void
    {
        $comparison = $this->comparison();

        $this->actingAs($this->curator())->post(route('admin.review-lists.entries.store'), [
            'review_list' => 'nueva',
            'title' => 'Desde la similitud',
            'pair' => $comparison->reference(),
        ])->assertSessionHas('success');

        $reviewList = ReviewList::query()->where('title', 'Desde la similitud')->firstOrFail();
        $this->assertSame(1, $reviewList->entries()->count());
    }

    public function test_adding_the_same_pair_twice_keeps_one_entry(): void
    {
        $comparison = $this->comparison();
        $reviewList = $this->reviewList([$comparison]);

        $this->actingAs($this->curator())->post(route('admin.review-lists.entries.store'), [
            'review_list' => $reviewList->ulid,
            'pair' => $comparison->reference(),
        ]);

        $this->assertSame(1, $reviewList->entries()->count());
    }

    public function test_an_expired_list_takes_no_more_pairs(): void
    {
        $reviewList = $this->reviewList([], null, ['expiry_days' => 1]);
        $reviewList->forceFill(['expires_at' => now()->subDay()])->save();

        $this->actingAs($this->curator())->post(route('admin.review-lists.entries.store'), [
            'review_list' => $reviewList->ulid,
            'pair' => $this->comparison()->reference(),
        ])->assertNotFound();
    }

    public function test_the_show_page_lists_pairs_suggestions_and_families(): void
    {
        $lost = $this->lostPost();
        $comparison = $this->comparison($lost);
        $suggested = $this->comparison($lost);
        $reviewList = $this->reviewList([$comparison], null, ['focus_pet_id' => $lost->petable_id]);

        $this->actingAs($this->curator())
            ->get(route('admin.review-lists.show', $reviewList))
            ->assertOk()
            ->assertSee($comparison->reference())
            ->assertSee($suggested->reference())
            ->assertSee('Enviar a todas');
    }

    public function test_dismissed_pairs_are_not_suggested(): void
    {
        $lost = $this->lostPost();
        $dismissed = $this->comparison($lost);
        $dismissed->forceFill(['owner_dismissed_at' => now()])->save();
        $reviewList = $this->reviewList([], null, ['focus_pet_id' => $lost->petable_id]);

        $this->actingAs($this->curator())
            ->get(route('admin.review-lists.show', $reviewList))
            ->assertOk()
            ->assertDontSee($dismissed->reference());
    }

    public function test_sending_mails_the_family_behind_a_post_of_the_list(): void
    {
        $lost = $this->lostPost();
        $reviewList = $this->reviewList([$this->comparison($lost)]);

        $this->actingAs($this->curator())
            ->post(route('admin.review-lists.send', $reviewList), ['side' => 'lost', 'post_id' => $lost->id])
            ->assertSessionHas('success');

        Mail::assertSent(ReviewListSent::class, fn (ReviewListSent $mail): bool => $mail->hasTo('perdido@test.com')
            && str_contains($mail->actionUrl, 'signature='));

        $recipient = ReviewListRecipient::query()->firstOrFail();
        $this->assertSame(1, $recipient->sends_count);
        $this->assertNotNull($reviewList->fresh()->sent_at);
    }

    public function test_a_list_never_goes_to_a_post_outside_it(): void
    {
        $reviewList = $this->reviewList([$this->comparison()]);
        $stranger = $this->lostPost();

        $this->actingAs($this->curator())
            ->post(route('admin.review-lists.send', $reviewList), ['side' => 'lost', 'post_id' => $stranger->id])
            ->assertStatus(422);

        Mail::assertNothingSent();
    }

    public function test_send_to_all_reaches_every_family_with_an_email(): void
    {
        $reviewList = $this->reviewList([
            $this->comparison(),
            $this->sighting(null, $this->seenPost(['contact_id' => Contact::factory()->create(['email' => null]), 'user_id' => null])),
        ]);

        $this->actingAs($this->curator())
            ->post(route('admin.review-lists.send-all', $reviewList))
            ->assertSessionHas('success', fn (string $message): bool => str_contains($message, '3 familias') && str_contains($message, '1 sin correo'));

        Mail::assertSent(ReviewListSent::class, 3);
    }

    public function test_copying_a_link_hands_over_a_signed_url(): void
    {
        $found = $this->foundPost(['contact_id' => Contact::factory()->create(['email' => null]), 'user_id' => null]);
        $reviewList = $this->reviewList([$this->comparison(null, $found)]);

        $this->actingAs($this->curator())
            ->post(route('admin.review-lists.link', $reviewList), ['side' => 'found', 'post_id' => $found->id])
            ->assertSessionHas('copied_link', fn (string $url): bool => str_contains($url, 'signature='));

        Mail::assertNothingSent();
    }

    public function test_the_guest_view_is_toggled_from_the_settings(): void
    {
        $reviewList = $this->reviewList([]);

        $this->actingAs($this->curator())->put(route('admin.review-lists.update', $reviewList), [
            'title' => 'Renombrada',
            'expires_on' => now()->addDays(5)->toDateString(),
            'guest_view_enabled' => '1',
        ])->assertSessionHas('success');

        $reviewList->refresh();
        $this->assertTrue($reviewList->guest_view_enabled);
        $this->assertSame('Renombrada', $reviewList->title);
    }

    public function test_removing_a_pair_only_touches_its_own_list(): void
    {
        $reviewList = $this->reviewList([$this->comparison()]);
        $other = $this->reviewList([$this->comparison()]);
        $entry = $other->entries()->firstOrFail();

        $this->actingAs($this->curator())
            ->delete(route('admin.review-lists.entries.destroy', [$reviewList, $entry]))
            ->assertNotFound();

        $this->actingAs($this->curator())
            ->delete(route('admin.review-lists.entries.destroy', [$other, $entry]))
            ->assertRedirect();

        $this->assertSame(0, $other->entries()->count());
    }

    public function test_the_index_finds_lists_by_any_code(): void
    {
        $lost = $this->lostPost();
        $comparison = $this->comparison($lost);
        $sighting = $this->sighting();
        $withComparison = $this->reviewList([$comparison], null, ['title' => 'Lista de la similitud']);
        $withSighting = $this->reviewList([$sighting], null, ['title' => 'Lista del avistaje']);
        $curator = $this->curator();

        foreach ([
            $withComparison->reference() => [$withComparison],
            $comparison->reference() => [$withComparison],
            $sighting->reference() => [$withSighting],
            $lost->petable->reference() => [$withComparison],
            $sighting->seenPet->petable->reference() => [$withSighting],
            'avistaje' => [$withSighting],
        ] as $query => $expected) {
            $response = $this->actingAs($curator)->get(route('admin.review-lists.index', ['buscar' => $query]))->assertOk();

            foreach ([$withComparison, $withSighting] as $reviewList) {
                in_array($reviewList, $expected, true)
                    ? $response->assertSee($reviewList->title)
                    : $response->assertDontSee($reviewList->title);
            }
        }
    }

    public function test_the_index_tabs_split_drafts_sent_and_expired_lists(): void
    {
        $draft = $this->reviewList([], null, ['title' => 'Borrador uno']);
        $sent = $this->reviewList([], null, ['title' => 'Enviada una']);
        $sent->forceFill(['sent_at' => now()])->save();
        $expired = $this->reviewList([], null, ['title' => 'Vencida una']);
        $expired->forceFill(['expires_at' => now()->subDay()])->save();
        $curator = $this->curator();

        $this->actingAs($curator)->get(route('admin.review-lists.index', ['estado' => 'borradores']))
            ->assertSee('Borrador uno')->assertDontSee('Enviada una')->assertDontSee('Vencida una');
        $this->actingAs($curator)->get(route('admin.review-lists.index', ['estado' => 'enviadas']))
            ->assertSee('Enviada una')->assertDontSee('Borrador uno');
        $this->actingAs($curator)->get(route('admin.review-lists.index', ['estado' => 'vencidas']))
            ->assertSee('Vencida una')->assertDontSee('Borrador uno');
        $this->actingAs($curator)->get(route('admin.review-lists.index'))
            ->assertSee('Borrador uno')->assertSee('Enviada una')->assertDontSee('Vencida una');
    }

    public function test_the_list_page_has_a_way_back_and_section_shortcuts(): void
    {
        $reviewList = $this->reviewList([$this->comparison()]);

        $this->actingAs($this->curator())
            ->get(route('admin.review-lists.show', $reviewList))
            ->assertSee('← Listas de revisión')
            ->assertSee('href="#familias"', false)
            ->assertSee('id="familias"', false);
    }

    public function test_the_pet_admin_page_lists_its_review_lists_and_offers_a_new_one(): void
    {
        $lost = $this->lostPost();
        $reviewList = $this->reviewList([$this->comparison($lost)], null, ['title' => 'Lista con Rocco']);
        $curator = $this->curator();
        Permission::findOrCreate('edit pet');
        $curator->givePermissionTo('edit pet');

        $this->actingAs($curator)
            ->get(route('admin.pets.edit', $lost->petable))
            ->assertOk()
            ->assertSee('Lista con Rocco')
            ->assertSee(route('admin.review-lists.show', $reviewList), false)
            ->assertSee('Nueva lista para '.$lost->petable->reference());
    }

    public function test_starting_a_list_from_a_pet_prefills_its_title(): void
    {
        $lost = $this->lostPost(['pet_name' => 'Rocco']);

        $this->actingAs($this->curator())
            ->get(route('admin.review-lists.create', ['mascota' => $lost->petable->reference()]))
            ->assertOk()
            ->assertSee('value="Lista de similitudes para Rocco"', false);
    }

    public function test_the_page_adds_pairs_without_reloading(): void
    {
        $comparison = $this->comparison();
        $reviewList = $this->reviewList([]);

        $this->actingAs($this->curator())
            ->postJson(route('admin.review-lists.entries.store'), [
                'review_list' => $reviewList->ulid,
                'pairs' => "{$comparison->reference()}\nMMS 999999",
            ])
            ->assertOk()
            ->assertJsonPath('level', 'success')
            ->assertJsonCount(1, 'pair_errors')
            ->assertJsonStructure(['message', 'sections' => ['header', 'nav', 'pares', 'agregar', 'familias']])
            ->assertJsonPath('sections.pares', fn (string $html): bool => str_contains($html, $comparison->reference()));
    }

    public function test_the_page_removes_pairs_without_reloading(): void
    {
        $comparison = $this->comparison();
        $reviewList = $this->reviewList([$comparison]);

        $this->actingAs($this->curator())
            ->deleteJson(route('admin.review-lists.entries.destroy', [$reviewList, $reviewList->entries()->firstOrFail()]))
            ->assertOk()
            ->assertJsonPath('sections.pares', fn (string $html): bool => ! str_contains($html, $comparison->reference()));
    }

    public function test_the_page_gets_a_copyable_link_and_sent_counters_in_place(): void
    {
        $lost = $this->lostPost();
        $reviewList = $this->reviewList([$this->comparison($lost)]);
        $curator = $this->curator();

        $this->actingAs($curator)
            ->postJson(route('admin.review-lists.link', $reviewList), ['side' => 'lost', 'post_id' => $lost->id])
            ->assertOk()
            ->assertJsonPath('copied_link', fn (string $url): bool => str_contains($url, 'signature='));

        $this->actingAs($curator)
            ->postJson(route('admin.review-lists.send', $reviewList), ['side' => 'lost', 'post_id' => $lost->id])
            ->assertOk()
            ->assertJsonPath('sections.familias', fn (string $html): bool => str_contains($html, 'Reenviar'));
    }

    public function test_the_page_shows_validation_problems_without_reloading(): void
    {
        $reviewList = $this->reviewList([]);

        $this->actingAs($this->curator())
            ->putJson(route('admin.review-lists.update', $reviewList), ['title' => ''])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['title', 'expires_on']);
    }
}
