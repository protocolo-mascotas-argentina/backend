<?php

namespace App\Http\Controllers\Admin;

use App\Enums\FinderRewardPreference;
use App\Http\Controllers\Controller;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Spatie\Activitylog\Models\Activity;

/**
 * Team-only board of reward opt-ins. The two tabs mean different things: a
 * family offering a reward on their lost post, and a finder saying how they
 * would like to be thanked on a found post.
 */
class RewardsController extends Controller
{
    private const PER_PAGE = 25;

    public function index(Request $request): View
    {
        $this->authorize('manage posts');

        $tab = $request->string('tab')->toString() === 'found' ? 'found' : 'lost';
        $status = $request->string('estado')->toString();
        $status = $status === 'todos' || PostStatus::tryFrom($status) !== null ? $status : PostStatus::ACTIVE->value;
        $preference = $tab === 'found' ? FinderRewardPreference::tryFrom($request->string('tipo')->toString()) : null;
        $search = trim($request->string('q')->toString());
        $sortByAmount = $request->string('orden')->toString() === 'monto';

        $posts = $this->filtered($tab === 'found' ? FoundPet::class : LostPet::class, $status, $search)
            ->when($preference !== null, fn (Builder $query) => $query->where('reward_type', $preference->value))
            ->when($sortByAmount, fn (Builder $query) => $query->orderByDesc('reward_amount'))
            ->latest('created_at')
            ->latest('id')
            ->with(['petable', 'location'])
            ->paginate(self::PER_PAGE)
            ->withQueryString();

        return view('admin.rewards.index', [
            'posts' => $posts,
            'enabledAt' => $tab === 'lost' ? $this->enabledAt($posts->getCollection()) : collect(),
            'currentTab' => $tab,
            'currentStatus' => $status,
            'currentPreference' => $preference,
            'currentSearch' => $search,
            'sortByAmount' => $sortByAmount,
            'filters' => array_filter([
                'tab' => $tab,
                'estado' => $status,
                'tipo' => $preference?->value,
                'q' => $search,
                'orden' => $sortByAmount ? 'monto' : null,
            ]),
            'speciesLabels' => collect(Species::cases())->mapWithKeys(fn (Species $species) => [$species->value => $species->label()]),
            'statuses' => collect(PostStatus::cases())->keyBy('value'),
            'preferences' => FinderRewardPreference::cases(),
            'counts' => [
                'lost' => $this->filtered(LostPet::class, $status, $search)->count(),
                'found' => $this->filtered(FoundPet::class, $status, $search)->count(),
            ],
        ]);
    }

    /**
     * @param  class-string<LostPet|FoundPet>  $model
     * @return Builder<covariant LostPet|FoundPet>
     */
    private function filtered(string $model, string $status, string $search): Builder
    {
        return $model::query()
            ->where('reward_optin', true)
            ->where('petable_type', Pet::class)
            ->whereHas('petable')
            ->when($status !== 'todos', fn (Builder $query) => $query->where('status', $status))
            ->when($search !== '', fn (Builder $query) => $this->filterBySearch($query, $search));
    }

    /**
     * The team quotes either the pet reference (MMN) or the pet's name.
     *
     * @param  Builder<covariant LostPet|FoundPet>  $query
     * @return Builder<covariant LostPet|FoundPet>
     */
    private function filterBySearch(Builder $query, string $search): Builder
    {
        if (Pet::isReference($search)) {
            return $query->where('petable_id', Pet::parseReference($search));
        }

        return $query->where('pet_name', 'like', '%'.$search.'%');
    }

    /**
     * When each family last switched their reward on, keyed by post id. Posts
     * whose reward predates the owner tool have no log entry and fall back to
     * the post date.
     *
     * @param  Collection<int, covariant LostPet|FoundPet>  $posts
     * @return Collection<int, Carbon|null>
     */
    private function enabledAt(Collection $posts): Collection
    {
        $loggedAt = Activity::query()
            ->where('subject_type', Pet::class)
            ->whereIn('subject_id', $posts->pluck('petable_id'))
            ->where('description', 'Ofreció una recompensa')
            ->selectRaw('subject_id, max(created_at) as enabled_at')
            ->groupBy('subject_id')
            ->pluck('enabled_at', 'subject_id');

        return $posts->mapWithKeys(fn (LostPet|FoundPet $post) => [
            $post->id => isset($loggedAt[$post->petable_id]) ? Carbon::parse($loggedAt[$post->petable_id]) : $post->created_at,
        ]);
    }
}
