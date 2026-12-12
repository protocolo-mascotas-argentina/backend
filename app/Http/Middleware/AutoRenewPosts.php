<?php

namespace App\Http\Middleware;

use App\Events\PostRenewed;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\User;
use App\Services\Renewal\RenewalEligibility;
use App\Utils\Enums\PostStatus;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AutoRenewPosts
{
    public function __construct(private RenewalEligibility $eligibility) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (auth()->check()) {
            $user = auth()->user();

            if ($user instanceof User) {
                $this->autoRenewUserPosts($user, $request);
            }
        }

        return $next($request);
    }

    protected function autoRenewUserPosts(User $user, Request $request): void
    {
        $renewedPosts = [];

        $renewedPosts = array_merge(
            $renewedPosts,
            $this->renewEligibleLostPets($user)
        );

        $renewedPosts = array_merge(
            $renewedPosts,
            $this->renewEligibleFoundPets($user)
        );

        if (count($renewedPosts) > 0) {
            event(new PostRenewed($user, posts: $renewedPosts));
            $this->notifyUser($request, $renewedPosts);
        }
    }

    /**
     * @return array<int, LostPet>
     */
    protected function renewEligibleLostPets(User $user): array
    {
        $renewedPosts = [];

        $eligiblePosts = LostPet::where('user_id', $user->id)
            ->where('status', PostStatus::ACTIVE->value)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now()->addDays(3))
            ->where('expires_at', '>=', now()->subDays(3))
            ->where(function ($query) {
                $query->whereNull('auto_renewed_at')
                    ->orWhere('auto_renewed_at', '<', now()->subDay());
            })
            ->with('petable')
            ->get();

        foreach ($eligiblePosts as $post) {
            if (! $this->eligibility->verdict($post)->allows()) {
                continue;
            }

            $pet = $post->petable;

            if (! $pet) {
                continue;
            }

            $post->auto_renewed_at = now();
            $post->save();

            $renewedPosts[] = $post;
        }

        return $renewedPosts;
    }

    /**
     * @return array<int, FoundPet>
     */
    protected function renewEligibleFoundPets(User $user): array
    {
        $renewedPosts = [];

        $eligiblePosts = FoundPet::where('user_id', $user->id)
            ->where('status', PostStatus::ACTIVE->value)
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now()->addDays(3))
            ->where('expires_at', '>=', now()->subDays(3))
            ->where(function ($query) {
                $query->whereNull('auto_renewed_at')
                    ->orWhere('auto_renewed_at', '<', now()->subDay());
            })
            ->with('petable')
            ->get();

        foreach ($eligiblePosts as $post) {
            if (! $this->eligibility->verdict($post)->allows()) {
                continue;
            }

            $pet = $post->petable;

            if (! $pet) {
                continue;
            }

            $post->auto_renewed_at = now();
            $post->save();

            $renewedPosts[] = $post;
        }

        return $renewedPosts;
    }

    /**
     * @param  array<int, LostPet|FoundPet>  $renewedPosts
     */
    protected function notifyUser(Request $request, array $renewedPosts): void
    {
        $renewedNames = array_map(function ($post) {
            return $post->pet_name ?: ($post instanceof LostPet ? 'tu mascota' : 'mascota encontrada');
        }, $renewedPosts);

        if (count($renewedPosts) === 1) {
            $post = $renewedPosts[0];
            $window = $post->renewalWindowLabel();
            $expiry = $post->expires_at->format('d/m/Y');

            $message = "Tu publicación de {$renewedNames[0]} fue renovada automáticamente por {$window} más. Vence el {$expiry}.";
        } else {
            $descriptions = array_map(function ($post, $name) {
                return $name.' (hasta el '.$post->expires_at->format('d/m/Y').')';
            }, $renewedPosts, $renewedNames);

            $names = implode(', ', array_slice($descriptions, 0, -1));
            $lastName = end($descriptions);
            $message = "Tus publicaciones de {$names} y {$lastName} fueron renovadas automáticamente.";
        }

        $request->session()->flash('auto_renewal_success', $message);
    }
}
