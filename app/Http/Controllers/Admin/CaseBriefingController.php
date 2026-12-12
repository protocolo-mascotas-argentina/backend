<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ShowCaseBriefingRequest;
use App\Models\Pet;
use App\Services\CaseBriefing\CaseBriefingBuilder;
use App\Services\CaseBriefing\CaseBriefingEntry;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Printable briefing of a handful of cases: the team pastes a list of MMN
 * references and gets A4 sheets, about five cases each, to see where every
 * case stands in one pass.
 */
class CaseBriefingController extends Controller
{
    public function __construct(private readonly CaseBriefingBuilder $builder) {}

    public function create(Request $request): View
    {
        $this->authorize('manage posts');

        return view('admin.case-briefing.create', [
            'cases' => $request->string('casos')->toString(),
            'maxCases' => CaseBriefingBuilder::MAX_CASES,
        ]);
    }

    public function show(ShowCaseBriefingRequest $request): View|RedirectResponse
    {
        $input = $request->string('casos')->toString();
        $parsed = $this->builder->parse($input);

        if ($parsed['ids'] === []) {
            return redirect()
                ->route('admin.case-briefing.create', ['casos' => $input])
                ->withErrors(['casos' => 'No reconocimos ninguna referencia. Usá MMN 123, una por línea o separadas por coma.']);
        }

        $entries = $this->builder->build($parsed['ids']);
        $foundIds = $entries->map(fn (CaseBriefingEntry $entry): int => $entry->pet->id)->all();

        return view('admin.case-briefing.show', [
            'entries' => $entries,
            'cases' => $input,
            'missing' => array_map(
                fn (int $id): string => Pet::referencePrefix().' '.$id,
                array_values(array_diff(array_slice($parsed['ids'], 0, CaseBriefingBuilder::MAX_CASES), $foundIds)),
            ),
            'maxCases' => CaseBriefingBuilder::MAX_CASES,
            'skipped' => max(0, count($parsed['ids']) - CaseBriefingBuilder::MAX_CASES),
            'unrecognized' => $parsed['unrecognized'],
            'generatedAt' => now(),
        ]);
    }
}
