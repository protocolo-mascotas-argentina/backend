<?php

namespace App\Services\Posts;

use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\SeenPet;
use App\Utils\Enums\PostStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Closes expired posts we can no longer write to.
 *
 * When an address bounces permanently we lose the only channel left to ask the
 * family whether the case is still open. If the post already expired nobody is
 * going to renew it either, so it is withdrawn instead of sitting there forever.
 * A post is only closed when every address on it is unusable — a bounced
 * contact email does not matter while the account behind the post still works.
 */
class DesistBouncedPosts
{
    /**
     * @var array<int, class-string<LostPet|FoundPet|SeenPet>>
     */
    private const POST_MODELS = [
        LostPet::class,
        FoundPet::class,
        SeenPet::class,
    ];

    /**
     * @return Collection<int, LostPet|FoundPet|SeenPet> the posts that were withdrawn
     */
    public function handle(string $email): Collection
    {
        $desisted = collect();

        foreach (self::POST_MODELS as $model) {
            $posts = $model::query()
                ->where('status', PostStatus::EXPIRED->value)
                ->where(function ($query) use ($email): void {
                    $query->whereHas('contact', fn ($contact) => $contact->where('email', $email))
                        ->orWhereHas('user', fn ($user) => $user->where('email', $email));
                })
                ->with(['contact', 'user'])
                ->get();

            foreach ($posts as $post) {
                if ($this->hasReachableEmail($post)) {
                    continue;
                }

                $post->update(['status' => PostStatus::DESISTED->value]);

                activity()
                    ->performedOn($post)
                    ->withProperties([
                        'type' => 'info',
                        'reason' => 'email_bounced',
                        'email' => $email,
                    ])
                    ->log('se dio de baja la publicación vencida por rebote de email');

                logger()->info('POST DESISTED BY BOUNCED EMAIL', [
                    'post' => $post::class,
                    'post_id' => $post->getKey(),
                    'email' => $email,
                ]);

                $desisted->push($post);
            }
        }

        return $desisted;
    }

    /**
     * Any address on the post that has not bounced still counts as a way in.
     */
    private function hasReachableEmail(LostPet|FoundPet|SeenPet $post): bool
    {
        return $this->isReachable($post->user) || $this->isReachable($post->contact);
    }

    private function isReachable(?Model $holder): bool
    {
        return $holder !== null
            && ! empty($holder->getAttribute('email'))
            && $holder->getAttribute('email_bounced_at') === null;
    }
}
