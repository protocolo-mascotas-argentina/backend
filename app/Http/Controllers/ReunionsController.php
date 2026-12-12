<?php

namespace App\Http\Controllers;

use App\Enums\ReunionReactionKind;
use App\Http\Requests\ReunionWallRequest;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\User;
use App\Services\Reunions\ReunionTimeline;
use App\Services\Reunions\ReunionWall;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Illuminate\Contracts\View\View;

class ReunionsController extends Controller
{
    public function index(ReunionWallRequest $request, ReunionWall $wall): View
    {
        $filters = $request->filters();
        $stats = $wall->stats();
        $cards = $wall->page($filters, (int) $request->validated('page', 1), $request->user())->withQueryString();

        return view('reunions.index', [
            'cards' => $cards,
            'heroPhotos' => $cards->getCollection()->pluck('photoUrl')->filter()->take(5)->values()->all(),
            'stats' => $stats,
            'medianText' => $stats['medianDays'] !== null ? ReunionTimeline::human($stats['medianDays']) : null,
            'earlyReportText' => $stats['earlyReport'] !== null
                ? [
                    'early' => ReunionTimeline::human($stats['earlyReport']['early']),
                    'late' => ReunionTimeline::human($stats['earlyReport']['late']),
                    'earlyWidth' => max(6, (int) round($stats['earlyReport']['early'] * 100 / max(1, $stats['earlyReport']['late']))),
                ]
                : null,
            'reactionKinds' => ReunionReactionKind::cases(),
            'filters' => $filters,
            'provinces' => $wall->provinces(),
            'speciesOptions' => Species::concrete(),
            'openPosts' => $this->openPostsOf($request->user()),
        ]);
    }

    /**
     * The viewer's own active posts, each one a door to its reunion form.
     *
     * @return array<int, array{name: string, url: string}>
     */
    private function openPostsOf(User $user): array
    {
        $posts = collect()
            ->concat(LostPet::query()->where('user_id', $user->id)->where('status', PostStatus::ACTIVE->value)->with('petable')->get())
            ->concat(FoundPet::query()->where('user_id', $user->id)->where('status', PostStatus::ACTIVE->value)->with('petable')->get());

        return $posts
            ->filter(fn (LostPet|FoundPet $post): bool => $post->petable !== null)
            ->map(fn (LostPet|FoundPet $post): array => [
                'name' => $post->pet_name ?: 'tu mascota',
                'url' => route('pet.action.reunited.create', $post->petable),
            ])
            ->values()
            ->all();
    }
}
