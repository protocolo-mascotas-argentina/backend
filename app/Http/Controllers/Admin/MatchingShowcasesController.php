<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreMatchingShowcaseRequest;
use App\Http\Requests\Admin\UpdateMatchingShowcaseRequest;
use App\Jobs\BuildMatchingShowcaseJob;
use App\Models\MatchingShowcase;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/**
 * Staff pick the lost cases that illustrate the matching funnel on
 * /como-funciona, build their snapshots, and decide which go live and in what
 * order. Building runs on the queue because it may score candidate photos.
 */
class MatchingShowcasesController extends Controller
{
    public function index(): View
    {
        return view('admin.matching-showcases.index', [
            'showcases' => MatchingShowcase::query()
                ->with('lostPet.petable')
                ->orderByRaw('published_at is null')
                ->orderBy('position')
                ->latest('id')
                ->get(),
        ]);
    }

    public function store(StoreMatchingShowcaseRequest $request): RedirectResponse
    {
        $lostPet = MatchingShowcase::resolveLostPet((string) $request->input('case'));

        if ($lostPet === null) {
            return redirect()->back()->withInput()->with('error', MatchingShowcase::lookupProblem((string) $request->input('case')));
        }

        $showcase = MatchingShowcase::query()->firstOrCreate(
            ['lost_pet_id' => $lostPet->id],
            ['created_by_user_id' => $request->user()->id, 'position' => (int) MatchingShowcase::query()->max('position') + 1],
        );

        $this->queueBuild($showcase);

        activity()
            ->causedBy($request->user())
            ->performedOn($lostPet)
            ->withProperties(['type' => 'info'])
            ->log('eligió el caso como vitrina de "Cómo funciona"');

        return redirect()->route('admin.matching-showcases.index')->with('success', 'Estamos armando la vitrina. Puede tardar unos minutos si hay fotos para comparar.');
    }

    public function rebuild(MatchingShowcase $matchingShowcase): RedirectResponse
    {
        $this->queueBuild($matchingShowcase);

        return redirect()->back()->with('success', 'Reconstrucción en cola.');
    }

    public function update(UpdateMatchingShowcaseRequest $request, MatchingShowcase $matchingShowcase): RedirectResponse
    {
        if ($request->has('published')) {
            if ($request->boolean('published') && ! $matchingShowcase->isPublishable()) {
                return redirect()->back()->with('error', 'Esta vitrina no se puede publicar: reconstruila o elegí un caso con más coincidencias en foto.');
            }

            $matchingShowcase->published_at = $request->boolean('published') ? ($matchingShowcase->published_at ?? now()) : null;
        }

        if ($request->has('owner_consulted')) {
            $matchingShowcase->owner_consulted = $request->boolean('owner_consulted');
        }

        if ($request->has('position')) {
            $matchingShowcase->position = (int) $request->input('position');
        }

        $matchingShowcase->save();

        return redirect()->back()->with('success', 'Vitrina actualizada.');
    }

    public function destroy(MatchingShowcase $matchingShowcase): RedirectResponse
    {
        $matchingShowcase->delete();

        return redirect()->route('admin.matching-showcases.index')->with('success', 'Vitrina eliminada.');
    }

    private function queueBuild(MatchingShowcase $showcase): void
    {
        $showcase->update(['build_requested_at' => now(), 'build_error' => null]);

        BuildMatchingShowcaseJob::dispatch($showcase);
    }
}
