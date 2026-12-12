<?php

namespace App\Http\Controllers;

use App\Enums\PetPostAbility;
use App\Http\Requests\CompletePostRequest;
use App\Models\FormSubmission;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Services\QuickPost\PostCompletion;
use App\Utils\Enums\Species;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

/**
 * "Completá tu publicación": a card per thing the post still lacks, answered
 * with taps and written one at a time. Opened from the quick form's success
 * page, the bell and the follow-up emails.
 */
class PostCompletionController extends Controller
{
    public function __construct(private PostCompletion $completion) {}

    public function show(Pet $pet): View
    {
        $post = $this->managedPost($pet);

        return view('post-completion.show', [
            'pet' => $pet,
            'post' => $post,
            'petName' => trim((string) $post->pet_name) ?: ($post instanceof LostPet ? 'tu mascota' : 'la mascota'),
            'isDog' => $pet->species === Species::DOG->value,
            'gaps' => $this->completion->gaps($post),
            'guesses' => $this->completion->guesses($post),
            'coatPalette' => $this->completion->coatPalette($pet),
            'collarPalette' => $this->completion->collarPalette(),
            'breedOptions' => $this->completion->breedOptions($pet),
            'formSubmission' => FormSubmission::query()->where('event_id', $post->token)->first(),
        ]);
    }

    /**
     * Saves one card. The page sends it in the background so the answers
     * still unsaved on the other cards stay where they are; without
     * JavaScript the form posts and the page reloads.
     */
    public function update(CompletePostRequest $request, Pet $pet): JsonResponse|RedirectResponse
    {
        $post = $this->managedPost($pet);
        $gap = $request->gap();

        if (in_array($gap, $this->completion->gaps($post), true)) {
            $this->completion->fill($post, $gap, $request->validated(), $request->user());
        }

        if ($request->expectsJson()) {
            return response()->json([
                'saved' => $gap,
                'gaps' => $this->completion->gaps($post->refresh()),
            ]);
        }

        return redirect()->route('pet.completion.show', $pet)->with('completed', $gap);
    }

    private function managedPost(Pet $pet): LostPet|FoundPet
    {
        $post = $pet->getPostModel();

        abort_unless($post instanceof LostPet || $post instanceof FoundPet, 404);
        $this->authorize(PetPostAbility::Manage, $post);

        return $post;
    }
}
