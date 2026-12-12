<?php

namespace App\Http\Controllers;

use App\Models\OutreachPlan;
use App\Models\OutreachTarget;
use App\Models\Pet;
use App\Models\SocialGroup;
use App\Services\Outreach\AttachOutreachTarget;
use App\Services\Outreach\BuildOutreachPlan;
use App\Services\Outreach\OutreachAccess;
use App\Services\Outreach\SendOutreachPlanEmail;
use App\Utils\Enums\OutreachTargetStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/**
 * The outreach plan of a case, seen by the family: the groups to post in and
 * which ones are already done. Moderators get the curation controls on the same
 * page, so there is a single list both sides look at.
 */
class PetOutreachController extends Controller
{
    public function __construct(private OutreachAccess $access) {}

    public function show(Request $request, Pet $pet): View
    {
        $plan = $this->planFor($pet);

        if ($request->hasValidSignature() && $request->query('token') === $plan->token) {
            $this->access->grant($request, $plan);
        }

        $canManage = $this->access->canManage($request->user());
        $canTrack = $this->access->canTrack($request, $plan);

        abort_unless($canTrack, 403, 'Este listado es privado del caso.');

        $plan->load(['targets.socialGroup', 'targets.publisher']);

        return view('pets.outreach.show', [
            'pet' => $pet,
            'plan' => $plan,
            'targets' => $plan->targets,
            'canManage' => $canManage,
            'statuses' => OutreachTargetStatus::cases(),
            'addableGroups' => $canManage ? $this->addableGroups($plan) : collect(),
        ]);
    }

    public function updateStatus(Request $request, Pet $pet, OutreachTarget $target): RedirectResponse|JsonResponse
    {
        $plan = $this->planFor($pet);

        abort_unless($this->access->canTrack($request, $plan), 403);
        abort_unless($target->outreach_plan_id === $plan->id, 404);

        $status = OutreachTargetStatus::tryFrom((string) $request->input('status'));

        abort_if($status === null, 422);

        $target->update([
            'status' => $status,
            'published_at' => $status === OutreachTargetStatus::PUBLISHED ? now() : null,
            'published_by' => $status === OutreachTargetStatus::PUBLISHED ? $request->user()?->id : null,
        ]);

        $message = "Grupo marcado como «{$status->label()}».";

        if ($request->expectsJson()) {
            $plan->load('targets');

            return response()->json([
                'message' => $message,
                'target_id' => $target->id,
                'status' => $status->value,
                'status_label' => $status->label(),
                'published_count' => $plan->publishedCount(),
                'pending_count' => $plan->pendingCount(),
            ]);
        }

        return back()->with('success', $message);
    }

    public function refresh(Request $request, Pet $pet, BuildOutreachPlan $builder): RedirectResponse
    {
        abort_unless($this->access->canManage($request->user()), 403);

        $builder->handle($pet, $request->user());

        return back()->with('success', 'Lista actualizada con los grupos que cubren la zona del caso.');
    }

    public function attach(Request $request, Pet $pet, AttachOutreachTarget $attacher): RedirectResponse
    {
        abort_unless($this->access->canManage($request->user()), 403);

        $validated = $request->validate([
            'social_group_id' => 'required|integer|exists:social_groups,id',
        ]);

        $attacher->handle(
            $this->planFor($pet),
            SocialGroup::findOrFail($validated['social_group_id']),
            $request->user(),
        );

        return back()->with('success', 'Grupo agregado a la lista.');
    }

    public function detach(Request $request, Pet $pet, OutreachTarget $target): RedirectResponse
    {
        abort_unless($this->access->canManage($request->user()), 403);
        abort_unless($target->outreach_plan_id === $this->planFor($pet)->id, 404);

        $target->delete();

        return back()->with('success', 'Grupo quitado de la lista.');
    }

    public function notify(Request $request, Pet $pet, SendOutreachPlanEmail $sender): RedirectResponse
    {
        abort_unless($this->access->canManage($request->user()), 403);

        $plan = $this->planFor($pet);

        if ($plan->targets()->count() === 0) {
            return back()->with('error', 'La lista está vacía: agregá al menos un grupo antes de enviarla.');
        }

        $email = $sender->handle($plan, $request->user());

        if ($email === null) {
            return back()->with('error', 'El caso no tiene un email de contacto donde enviar la lista.');
        }

        return back()->with('success', "Lista enviada a {$email}.");
    }

    private function planFor(Pet $pet): OutreachPlan
    {
        $plan = OutreachPlan::where('pet_id', $pet->id)->first();

        abort_if($plan === null, 404, 'Este caso todavía no tiene una lista de difusión.');

        return $plan;
    }

    /**
     * Active groups a moderator can still add by hand, i.e. everything in the
     * directory that is not already on the list.
     *
     * @return Collection<int, SocialGroup>
     */
    private function addableGroups(OutreachPlan $plan): Collection
    {
        return SocialGroup::query()
            ->active()
            ->whereNotIn('id', $plan->targets()->pluck('social_group_id'))
            ->orderBy('name')
            ->limit(500)
            ->get();
    }
}
