<?php

namespace Tests\Feature;

use App\Events\NewComparisonCommentCreated;
use App\Http\Controllers\PetComparisonCommentController;
use App\Models\Contact;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PetComparison;
use App\Models\User;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\CoversClass;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

#[CoversClass(PetComparisonCommentController::class)]
class PetComparisonCommentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Permission::findOrCreate('manage posts');

        Storage::fake('public');
    }

    public function test_a_logged_in_user_can_comment_a_comparison(): void
    {
        Event::fake([NewComparisonCommentCreated::class]);

        $comparison = $this->comparison();
        $user = User::factory()->create();

        $response = $this->actingAs($user)
            ->postJson(route('pet.matches.comment', $comparison), [
                'comment' => 'Tiene la misma mancha en la pata izquierda.',
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('comment.comment', 'Tiene la misma mancha en la pata izquierda.')
            ->assertJsonPath('comment.user.name', $user->name);

        $this->assertDatabaseHas('comments', [
            'commentable_id' => $comparison->id,
            'commentable_type' => PetComparison::class,
            'user_id' => $user->id,
            'comment' => 'Tiene la misma mancha en la pata izquierda.',
        ]);

        Event::assertDispatched(NewComparisonCommentCreated::class);
    }

    public function test_a_guest_cannot_comment(): void
    {
        $comparison = $this->comparison();

        $this->postJson(route('pet.matches.comment', $comparison), [
            'comment' => 'Hola',
        ])->assertUnauthorized();

        $this->assertDatabaseCount('comments', 0);
    }

    public function test_an_empty_comment_is_rejected(): void
    {
        $comparison = $this->comparison();

        $this->actingAs(User::factory()->create())
            ->postJson(route('pet.matches.comment', $comparison), ['comment' => ' '])
            ->assertUnprocessable()
            ->assertJsonValidationErrorFor('comment');

        $this->assertDatabaseCount('comments', 0);
    }

    public function test_the_report_page_lists_the_comments_and_the_composer(): void
    {
        $comparison = $this->comparison();
        $user = User::factory()->create(['name' => 'Vecina del barrio']);

        $comparison->commentBy($user, 'La vi en la plaza el martes.');

        $this->actingAs(User::factory()->create())
            ->get(route('pet.matches.show', $comparison))
            ->assertOk()
            ->assertSee('Comentarios')
            ->assertSee('La vi en la plaza el martes.')
            ->assertSee('Agregá un comentario');
    }

    public function test_a_guest_reading_the_page_is_invited_to_log_in_to_comment(): void
    {
        $comparison = $this->comparison();

        $this->get(route('pet.matches.show', $comparison))
            ->assertOk()
            ->assertSee('Para comentar necesitás')
            ->assertDontSee('Agregá un comentario');
    }

    public function test_deleting_a_comparison_removes_its_comments(): void
    {
        $comparison = $this->comparison();

        $comparison->commentBy(User::factory()->create(), 'Se parecen mucho.');

        $comparison->delete();

        $this->assertDatabaseCount('comments', 0);
    }

    private function comparison(): PetComparison
    {
        $defaults = ['species' => Species::DOG->value];

        $lostPet = LostPet::factory()->create([
            'contact_id' => Contact::factory(),
            'petable_id' => Pet::factory()->create($defaults),
            'petable_type' => Pet::class,
            'status' => PostStatus::ACTIVE->value,
        ]);

        $foundPet = FoundPet::factory()->create([
            'contact_id' => Contact::factory(),
            'petable_id' => Pet::factory()->create($defaults),
            'petable_type' => Pet::class,
            'status' => PostStatus::ACTIVE->value,
        ]);

        return PetComparison::create([
            'lost_pet_id' => $lostPet->id,
            'found_pet_id' => $foundPet->id,
            'score' => 900,
            'match' => 92,
            'version' => 6,
            'distance' => 4,
        ]);
    }
}
