<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SearchWalkRosterRequest;
use App\Services\SearchWalks\SearchWalkRoster;
use App\Utils\Enums\PostStatus;
use App\Utils\Enums\Species;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Who is counted in for the caminatas solidarias, grouped by zone so staff can
 * see where there are enough people to organize a walk.
 *
 * @phpstan-import-type Person from SearchWalkRoster
 */
class SearchWalksAdminController extends Controller
{
    private const int PER_PAGE = 50;

    public function __construct(private SearchWalkRoster $roster)
    {
        $this->middleware(['auth', 'can:manage local networks']);
    }

    public function index(SearchWalkRosterRequest $request): View
    {
        $people = $this->roster->people($request->filters());
        $zone = $request->zone();
        $listed = $this->inZone($people, $zone);

        return view('admin.search-walks.index', [
            'groups' => $this->roster->groups($people),
            'people' => new LengthAwarePaginator(
                $listed->forPage(LengthAwarePaginator::resolveCurrentPage(), self::PER_PAGE)->values(),
                $listed->count(),
                self::PER_PAGE,
                null,
                ['path' => $request->url(), 'query' => $request->query()],
            ),
            'filters' => [...$request->filters(), 'zone' => $zone],
            'zoneLabel' => $zone !== null ? $people->firstWhere('group.key', $zone)['group']['label'] ?? null : null,
            'statuses' => PostStatus::cases(),
            'species' => Species::concrete(),
            'minGroup' => (int) config('biz.search_walks.min_group', 3),
        ]);
    }

    public function export(SearchWalkRosterRequest $request): StreamedResponse
    {
        $people = $this->inZone($this->roster->people($request->filters()), $request->zone());

        return response()->streamDownload(function () use ($people): void {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['Nombre', 'Email', 'Teléfono', 'Motivos', 'Zona', 'Barrio / localidad', 'Red Local', 'Anotado el']);

            foreach ($people as $person) {
                fputcsv($output, [
                    $person['name'],
                    $person['email'],
                    $person['phone'],
                    $person['reasons']->map(fn (array $reason): string => trim($reason['label'].' '.$reason['pet']?->reference()))->implode(' · '),
                    $person['group']['label'],
                    collect([$person['location']?->zone, $person['location']?->city])->filter()->implode(', '),
                    $person['network']?->name,
                    $person['opted_in_at']->format('Y-m-d H:i'),
                ]);
            }

            fclose($output);
        }, 'caminatas-solidarias-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    /**
     * @param  Collection<int, Person>  $people
     * @return Collection<int, Person>
     */
    private function inZone(Collection $people, ?string $zone): Collection
    {
        return $zone === null ? $people : $people->where('group.key', $zone)->values();
    }
}
