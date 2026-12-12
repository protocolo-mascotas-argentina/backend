<?php

namespace Tests\Feature;

use App\Http\Controllers\SubmissionsController;
use App\Models\FormSubmission;
use App\Models\FoundPet;
use App\Models\LostPet;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use PHPUnit\Framework\Attributes\CoversClass;
use Tests\TestCase;

#[CoversClass(SubmissionsController::class)]
class SubmissionsControllerTest extends TestCase
{
    use DatabaseTransactions;

    public function test_index_loads_each_submission_post_and_pet_eagerly(): void
    {
        $this->assertTrue(Model::preventsLazyLoading(), 'Without the lazy loading guard this test proves nothing.');

        $posts = [LostPet::factory()->create(), FoundPet::factory()->create(), LostPet::factory()->create()];
        foreach ($posts as $post) {
            $submission = FormSubmission::factory()->create();
            $submission->reportable()->associate($post)->save();
        }
        FormSubmission::factory()->create();

        $response = $this->get(route('submissions.index'));

        $response->assertOk();
        $response->assertViewIs('submissions.index');
        foreach ($posts as $post) {
            $response->assertSee(route('pet.profile', $post->petable_id), false);
        }
    }
}
