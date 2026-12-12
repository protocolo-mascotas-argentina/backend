<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pet;
use App\Models\PostCheckin;
use App\Services\Checkin\SendPostCheckin;
use App\Utils\Enums\PostCheckinAnswer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Moderator side of the check-in: ask the person behind the case whether they
 * are still there — the family still searching, the transit still holding the
 * pet — and read back what everyone answered.
 */
class PetCheckinController extends Controller
{
    /**
     * The check-in board. Answers first, because what the team acts on is what
     * came back; the pending and stale tabs are there to chase the silence.
     */
    public function index(Request $request): View
    {
        $this->authorize('manage posts');

        $state = $request->string('estado')->toString();
        $answer = $request->string('respuesta')->toString();
        $search = trim($request->string('q')->toString());

        $state = in_array($state, ['respondidos', 'pendientes', 'vencidos', 'todos'], true) ? $state : 'respondidos';
        $answer = in_array($answer, array_column(PostCheckinAnswer::cases(), 'value'), true) ? $answer : '';

        $checkins = $this->filtered($state)
            ->when($answer !== '', fn (Builder $query) => $query->where('answer', $answer))
            ->when($search !== '', fn (Builder $query) => $this->filterBySearch($query, $search))
            ->with(['pet', 'post', 'sentBy'])
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.checkins.index', [
            'checkins' => $checkins,
            'currentState' => $state,
            'currentAnswer' => $answer,
            'currentSearch' => $search,
            'answers' => PostCheckinAnswer::cases(),
            'counts' => [
                'respondidos' => PostCheckin::query()->answered()->count(),
                'pendientes' => PostCheckin::query()->awaitingAnswer()->count(),
                'vencidos' => PostCheckin::query()->stale()->count(),
                'todos' => PostCheckin::query()->count(),
            ],
            'answerCounts' => PostCheckin::query()
                ->answered()
                ->selectRaw('answer, count(*) as total')
                ->groupBy('answer')
                ->pluck('total', 'answer'),
        ]);
    }

    /**
     * @return Builder<PostCheckin>
     */
    private function filtered(string $state): Builder
    {
        return match ($state) {
            'pendientes' => PostCheckin::query()->awaitingAnswer(),
            'vencidos' => PostCheckin::query()->stale(),
            'todos' => PostCheckin::query(),
            default => PostCheckin::query()->answered(),
        };
    }

    /**
     * The team quotes either the pet reference (MMN) or the email we wrote to.
     *
     * @param  Builder<PostCheckin>  $query
     * @return Builder<PostCheckin>
     */
    private function filterBySearch(Builder $query, string $search): Builder
    {
        if (Pet::isReference($search)) {
            return $query->where('pet_id', Pet::parseReference($search));
        }

        return $query->where(
            fn (Builder $match) => $match
                ->where('email', 'like', '%'.$search.'%')
                ->orWhere('name', 'like', '%'.$search.'%')
        );
    }

    public function send(Request $request, Pet $pet, SendPostCheckin $sender): RedirectResponse
    {
        $this->authorize('manage posts');

        $post = $pet->getCasePost();

        if ($post === null) {
            return back()->with('error', 'Este MMN no tiene una publicación a la que hacerle seguimiento.');
        }

        $result = $sender->handle($post, $request->user(), $request->boolean('force'));

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }
}
