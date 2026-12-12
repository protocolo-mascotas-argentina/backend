<?php

namespace Tests\Feature\ReviewLists\Concerns;

use App\Models\Contact;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\PetComparison;
use App\Models\PetSightseeing;
use App\Models\ReviewList;
use App\Models\ReviewListRecipient;
use App\Models\SeenPet;
use App\Models\User;
use App\Services\ReviewList\ReviewListComposer;
use App\Services\ReviewList\ReviewListDelivery;
use App\Services\ReviewList\ReviewListPresenter;
use App\Utils\Enums\PostStatus;
use Spatie\Permission\Models\Permission;

trait BuildsReviewLists
{
    protected function curator(): User
    {
        Permission::findOrCreate('manage lists');

        return User::factory()->create()->givePermissionTo('manage lists');
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function lostPost(array $attributes = []): LostPet
    {
        return LostPet::factory()->create(array_merge([
            'contact_id' => Contact::factory()->create(['email' => 'perdido@test.com', 'mobile' => '11 5555 1111']),
            'user_id' => User::factory(),
            'status' => PostStatus::ACTIVE->value,
            'privacy_level' => 1,
        ], $attributes));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function foundPost(array $attributes = []): FoundPet
    {
        return FoundPet::factory()->create(array_merge([
            'contact_id' => Contact::factory()->create(['email' => 'encontrado@test.com', 'mobile' => '11 5555 2222']),
            'user_id' => User::factory(),
            'status' => PostStatus::ACTIVE->value,
            'privacy_level' => 1,
        ], $attributes));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    protected function seenPost(array $attributes = []): SeenPet
    {
        return SeenPet::factory()->create(array_merge([
            'contact_id' => Contact::factory()->create(['email' => 'avistado@test.com', 'mobile' => '11 5555 3333']),
            'status' => PostStatus::ACTIVE->value,
            'privacy_level' => 1,
        ], $attributes));
    }

    protected function comparison(?LostPet $lost = null, ?FoundPet $found = null): PetComparison
    {
        return PetComparison::create([
            'lost_pet_id' => ($lost ?? $this->lostPost())->id,
            'found_pet_id' => ($found ?? $this->foundPost())->id,
            'score' => 900,
            'match' => 88,
            'version' => 6,
            'distance' => 4,
        ]);
    }

    protected function sighting(?LostPet $lost = null, ?SeenPet $seen = null): PetSightseeing
    {
        return PetSightseeing::create([
            'lost_pet_id' => ($lost ?? $this->lostPost())->id,
            'seen_pet_id' => ($seen ?? $this->seenPost())->id,
            'score' => 800,
            'match' => 81,
            'version' => 6,
            'distance' => 2,
        ]);
    }

    /**
     * @param  array<int, PetComparison|PetSightseeing>  $pairs
     */
    protected function reviewList(array $pairs, ?User $curator = null, array $attributes = []): ReviewList
    {
        $curator ??= $this->curator();
        $composer = app(ReviewListComposer::class);

        $reviewList = $composer->create(array_merge(['title' => 'Lista de similitudes para Firulais'], $attributes), $curator);

        foreach ($pairs as $pair) {
            $composer->add($reviewList, $pair, $curator);
        }

        return $reviewList->fresh();
    }

    protected function recipientFor(ReviewList $reviewList, LostPet|FoundPet|SeenPet $post): ReviewListRecipient
    {
        app(ReviewListPresenter::class)->loadEntries($reviewList);

        return app(ReviewListDelivery::class)->recipientFor($reviewList, $post->fresh());
    }
}
