<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreSocialGroupRequest;
use App\Http\Requests\Admin\UpdateSocialGroupRequest;
use App\Models\SocialGroup;
use App\Models\SocialGroupCandidate;
use App\Utils\Enums\SocialGroupStatus;
use App\Utils\Enums\SocialPlatform;
use App\Utils\Enums\Species;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class SocialGroupController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'can:manage social groups']);
    }

    public function index(Request $request): View
    {
        $groups = $this->filtered($request)
            ->with('creator')
            ->orderByDesc('rating')
            ->orderBy('name')
            ->paginate(30)
            ->withQueryString();

        return view('admin.social-groups.index', [
            'groups' => $groups,
            'platforms' => SocialPlatform::cases(),
            'speciesOptions' => Species::cases(),
            'statuses' => SocialGroupStatus::cases(),
            'pendingCount' => SocialGroupCandidate::query()->pending()->count(),
            'filters' => $request->only(['q', 'platform', 'species', 'status']),
        ]);
    }

    /**
     * Coverage map of the directory: every group is a circle of radius_km around
     * its center, so a moderator sees at a glance which areas are covered and
     * which are blind spots.
     */
    public function map(Request $request): View
    {
        $groups = $this->filtered($request)
            ->orderBy('name')
            ->get();

        [$located, $unlocated] = $groups->partition(
            fn (SocialGroup $group): bool => $group->center_lat !== null && $group->center_lng !== null
        );

        return view('admin.social-groups.map', [
            'markers' => $located->map(fn (SocialGroup $group): array => [
                'id' => $group->id,
                'name' => $group->name,
                'platform' => $group->platform->value,
                'platform_label' => $group->platform->label(),
                'species_label' => $this->speciesLabel($group->species),
                'area_label' => $group->area_label,
                'rating' => $group->rating,
                'members_count' => $group->members_count,
                'radius_km' => $group->radius_km,
                'lat' => $group->center_lat,
                'lng' => $group->center_lng,
                'active' => $group->status === SocialGroupStatus::ACTIVE,
                'status_label' => $group->status->label(),
                'url' => $group->url,
                'edit_url' => route('admin.social-groups.edit', $group),
            ])->values(),
            'unlocated' => $unlocated->values(),
            'platforms' => SocialPlatform::cases(),
            'speciesOptions' => Species::cases(),
            'statuses' => SocialGroupStatus::cases(),
            'filters' => $request->only(['q', 'platform', 'species', 'status']),
        ]);
    }

    public function create(): View
    {
        return view('admin.social-groups.create', $this->formOptions());
    }

    public function store(StoreSocialGroupRequest $request): RedirectResponse
    {
        $group = SocialGroup::create([
            ...$request->validated(),
            'created_by' => $request->user()->id,
            ...$this->ratingStamp($request->input('rating'), $request->user()->id),
        ]);

        activity()
            ->performedOn($group)
            ->causedBy($request->user())
            ->log('agregó un grupo comunitario al directorio');

        return redirect()
            ->route('admin.social-groups.index')
            ->with('success', 'Grupo agregado al directorio.');
    }

    public function edit(SocialGroup $socialGroup): View
    {
        return view('admin.social-groups.edit', [
            'group' => $socialGroup,
            ...$this->formOptions(),
        ]);
    }

    public function update(UpdateSocialGroupRequest $request, SocialGroup $socialGroup): RedirectResponse
    {
        $ratingChanged = (int) $request->input('rating') !== (int) $socialGroup->rating;

        $socialGroup->update([
            ...$request->validated(),
            ...($ratingChanged ? $this->ratingStamp($request->input('rating'), $request->user()->id) : []),
        ]);

        activity()
            ->performedOn($socialGroup)
            ->causedBy($request->user())
            ->log('actualizó un grupo comunitario del directorio');

        return redirect()
            ->route('admin.social-groups.index')
            ->with('success', 'Grupo actualizado.');
    }

    public function destroy(Request $request, SocialGroup $socialGroup): RedirectResponse
    {
        $socialGroup->delete();

        activity()
            ->performedOn($socialGroup)
            ->causedBy($request->user())
            ->log('eliminó un grupo comunitario del directorio');

        return redirect()
            ->route('admin.social-groups.index')
            ->with('success', 'Grupo eliminado.');
    }

    /**
     * How the directory names the species a group serves, matching the badge
     * used in the listing.
     */
    private function speciesLabel(Species $species): string
    {
        return match ($species) {
            Species::DOG => 'Perros',
            Species::CAT => 'Gatos',
            Species::ANY => 'Ambas',
        };
    }

    /**
     * The directory search shared by the list and the coverage map.
     *
     * @return Builder<SocialGroup>
     */
    private function filtered(Request $request): Builder
    {
        return SocialGroup::query()
            ->when($request->filled('q'), function (Builder $query) use ($request): void {
                $term = '%'.$request->string('q')->trim().'%';
                $query->where(function (Builder $inner) use ($term): void {
                    $inner->where('name', 'like', $term)
                        ->orWhere('area_label', 'like', $term)
                        ->orWhere('url', 'like', $term);
                });
            })
            ->when($request->filled('platform'), fn (Builder $query) => $query->where('platform', $request->string('platform')))
            ->when($request->filled('species'), fn (Builder $query) => $query->where('species', $request->string('species')))
            ->when($request->filled('status'), fn (Builder $query) => $query->where('status', $request->string('status')));
    }

    /**
     * @return array{rating: ?int, rated_by: ?int, rated_at: ?Carbon}
     */
    private function ratingStamp(mixed $rating, int $userId): array
    {
        $rating = $rating === null || $rating === '' ? null : (int) $rating;

        return [
            'rating' => $rating,
            'rated_by' => $rating === null ? null : $userId,
            'rated_at' => $rating === null ? null : now(),
        ];
    }

    /**
     * @return array{platforms: array<int, SocialPlatform>, speciesOptions: array<int, Species>, statuses: array<int, SocialGroupStatus>}
     */
    private function formOptions(): array
    {
        return [
            'platforms' => SocialPlatform::cases(),
            'speciesOptions' => Species::cases(),
            'statuses' => SocialGroupStatus::cases(),
        ];
    }
}
