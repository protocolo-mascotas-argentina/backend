<?php

namespace Tests\Feature\Ownership;

use App\Http\Controllers\Ownership\PostOwnershipController;
use App\Http\Requests\TransferPostOwnershipRequest;
use App\Models\PostOwnershipOffer;
use App\Models\User;
use App\Services\Ownership\PostOwnershipTerms;
use App\Services\Ownership\PostOwnershipTransfer;
use App\View\Components\Ownership\OfferCard;
use App\View\Components\Ownership\StaffTools;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\Feature\Inbox\BuildsInboxThreads;
use Tests\TestCase;

#[CoversClass(PostOwnershipController::class)]
#[CoversClass(TransferPostOwnershipRequest::class)]
#[CoversClass(OfferCard::class)]
#[CoversClass(StaffTools::class)]
class PostOwnershipFlowTest extends TestCase
{
    use BuildsInboxThreads;
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        Mail::fake();
    }

    public function test_staff_see_the_transfer_tools_and_others_do_not(): void
    {
        $owner = User::factory()->create();
        $post = $this->lostPost($owner);

        $this->actingAs($this->staff())->get(route('pet.profile', $post->petable))
            ->assertOk()
            ->assertSee('data-ownership-staff-tools', false);

        $this->actingAs($owner)->get(route('pet.profile', $post->petable))
            ->assertOk()
            ->assertDontSee('data-ownership-staff-tools', false);
    }

    public function test_staff_offer_the_post_by_email(): void
    {
        $recipient = User::factory()->create(['email' => 'familia@example.com']);
        $post = $this->lostPost(User::factory()->create());

        $this->actingAs($this->staff())
            ->post(route('pet.ownership.store', $post->petable), [
                'recipient' => 'familia@example.com',
                'reason' => 'La familia ya tiene cuenta.',
                'keep_previous_holder' => '1',
            ])
            ->assertRedirect(route('pet.profile', $post->petable).'#traspaso-equipo')
            ->assertSessionHas('ownership');

        $offer = PostOwnershipOffer::query()->sole();
        $this->assertTrue($offer->toUser->is($recipient));
        $this->assertTrue($offer->keep_previous_holder);
        $this->assertNull($offer->accepted_at);
    }

    public function test_staff_transfer_the_post_at_once_by_account_number(): void
    {
        $recipient = User::factory()->create();
        $post = $this->lostPost(User::factory()->create());

        $this->actingAs($this->staff())
            ->post(route('pet.ownership.store', $post->petable), [
                'recipient' => (string) $recipient->id,
                'reason' => 'Cuenta nueva de la misma persona.',
                'keep_previous_holder' => '0',
                'transfer_now' => '1',
            ])
            ->assertSessionHas('ownership', "El aviso pasó a {$recipient->name}.");

        $this->assertSame($recipient->id, $post->fresh()->user_id);
        $this->assertFalse(PostOwnershipOffer::query()->sole()->keep_previous_holder);
    }

    public function test_an_unknown_recipient_is_reported_back_without_an_offer(): void
    {
        $post = $this->lostPost(User::factory()->create());

        $this->actingAs($this->staff())
            ->post(route('pet.ownership.store', $post->petable), [
                'recipient' => 'nadie@example.com',
                'reason' => 'La familia ya tiene cuenta.',
            ])
            ->assertSessionHas('ownership_error');

        $this->assertFalse(PostOwnershipOffer::query()->exists());
    }

    public function test_the_reason_is_required(): void
    {
        $post = $this->lostPost(User::factory()->create());

        $this->actingAs($this->staff())
            ->post(route('pet.ownership.store', $post->petable), ['recipient' => 'x@example.com'])
            ->assertSessionHasErrors('reason');
    }

    public function test_people_without_the_permission_cannot_transfer(): void
    {
        $owner = User::factory()->create();
        $post = $this->lostPost($owner);

        $this->actingAs($owner)
            ->post(route('pet.ownership.store', $post->petable), [
                'recipient' => (string) User::factory()->create()->id,
                'reason' => 'Me lo quiero pasar.',
                'transfer_now' => '1',
            ])
            ->assertForbidden();

        $this->assertSame($owner->id, $post->fresh()->user_id);
    }

    public function test_the_recipient_sees_the_offer_and_accepts_it(): void
    {
        $recipient = User::factory()->create();
        $post = $this->lostPost(User::factory()->create());
        $offer = app(PostOwnershipTransfer::class)->offer($this->staff(), $post, $recipient, new PostOwnershipTerms('La familia ya tiene cuenta.'));

        $this->actingAs($recipient)->get(route('pet.profile', $post->petable))
            ->assertOk()
            ->assertSee('Te ofrecen quedarte a cargo de este aviso')
            ->assertSee(route('pet.ownership.accept', [$post->petable, $offer]), false);

        $this->actingAs(User::factory()->create())->get(route('pet.profile', $post->petable))
            ->assertDontSee('data-ownership-offer', false);

        $this->actingAs($recipient)
            ->post(route('pet.ownership.accept', [$post->petable, $offer]))
            ->assertRedirect(route('pet.profile', $post->petable))
            ->assertSessionHas('ownership');

        $this->assertSame($recipient->id, $post->fresh()->user_id);
    }

    public function test_someone_else_cannot_accept_the_offer(): void
    {
        $owner = User::factory()->create();
        $post = $this->lostPost($owner);
        $offer = app(PostOwnershipTransfer::class)->offer($this->staff(), $post, User::factory()->create(), new PostOwnershipTerms('La familia ya tiene cuenta.'));

        $this->actingAs(User::factory()->create())
            ->post(route('pet.ownership.accept', [$post->petable, $offer]))
            ->assertSessionHas('ownership_error', PostOwnershipTransfer::INVALID_OFFER);

        $this->assertSame($owner->id, $post->fresh()->user_id);
    }

    public function test_an_offer_for_another_post_is_not_found(): void
    {
        $recipient = User::factory()->create();
        $post = $this->lostPost(User::factory()->create());
        $other = $this->lostPost(User::factory()->create());
        $offer = app(PostOwnershipTransfer::class)->offer($this->staff(), $post, $recipient, new PostOwnershipTerms('La familia ya tiene cuenta.'));

        $this->actingAs($recipient)
            ->post(route('pet.ownership.accept', [$other->petable, $offer]))
            ->assertNotFound();
    }

    public function test_the_recipient_declines_and_staff_cancel(): void
    {
        $recipient = User::factory()->create();
        $staff = $this->staff();
        $post = $this->lostPost(User::factory()->create());
        $transfer = app(PostOwnershipTransfer::class);

        $declined = $transfer->offer($staff, $post, $recipient, new PostOwnershipTerms('Primera oferta.'));
        $this->actingAs($recipient)->post(route('pet.ownership.decline', [$post->petable, $declined]))->assertSessionHas('ownership');
        $this->assertNotNull($declined->fresh()->declined_at);

        $cancelled = $transfer->offer($staff, $post, $recipient, new PostOwnershipTerms('Segunda oferta.'));
        $this->actingAs($recipient)->delete(route('pet.ownership.cancel', [$post->petable, $cancelled]))->assertForbidden();
        $this->actingAs($staff)->delete(route('pet.ownership.cancel', [$post->petable, $cancelled]))->assertSessionHas('ownership');
        $this->assertNotNull($cancelled->fresh()->cancelled_at);

        $this->actingAs($staff)->get(route('pet.profile', $post->petable))
            ->assertSee('Rechazado')
            ->assertSee('Cancelado')
            ->assertSee('Segunda oferta.');
    }

    public function test_the_admin_pet_screen_links_to_the_transfer_tools(): void
    {
        $staff = $this->staff();
        Permission::findOrCreate('edit pet');
        $staff->givePermissionTo('edit pet');
        $post = $this->lostPost(User::factory()->create());

        $this->actingAs($staff)->get(route('admin.pets.edit', $post->petable))
            ->assertOk()
            ->assertSee('data-admin-ownership-link', false);
    }

    private function staff(): User
    {
        Permission::findOrCreate('transfer post ownership');

        $user = User::factory()->create(['name' => 'Moderadora Ana']);
        $user->givePermissionTo('transfer post ownership');

        return $user;
    }
}
