<?php

namespace App\Http\Controllers\Admin;

use App\Enums\InstagramPostStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PublishInstagramPostRequest;
use App\Models\FoundPet;
use App\Models\InstagramPost;
use App\Models\LostPet;
use App\Models\SeenPet;
use App\Services\Instagram\InstagramCollaboratorCandidate;
use App\Services\Instagram\InstagramCollaborators;
use App\Services\Instagram\InstagramPetPublishing;
use App\Services\Instagram\InstagramPublisher;
use App\Services\Instagram\InstagramReadiness;
use App\Services\Instagram\InstagramSchedule;
use App\Services\Instagram\InstagramSuggestions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use RuntimeException;

/**
 * Send a case to our Instagram account: pick one of the suggested cases or
 * look one up by MMN, read and edit the suggested caption next to the framed
 * photos, then publish it now or put it in the posting queue. Several cases
 * can be queued at once from the suggestions or a pasted list of MMNs. Posts
 * whose family later said no are listed for deleting by hand; the history
 * below lists every attempt with its link.
 */
class InstagramPublishingController extends Controller
{
    public function index(Request $request, InstagramPetPublishing $publishing, InstagramPublisher $publisher, InstagramSuggestions $suggestions, InstagramReadiness $readiness, InstagramCollaborators $collaborators, InstagramSchedule $schedule): View
    {
        $this->authorize('system');

        $reference = trim((string) $request->query('referencia', ''));
        $post = $reference === '' ? null : $publishing->find($reference);
        $editing = $post === null ? null : $this->editing($request, $post);
        $blockers = $post === null ? [] : $publishing->blockers($post);
        $preview = $post === null || $blockers !== [] ? null : $publishing->lightPreview($post);
        $batch = $schedule->parseReferences($request->query('lote'));
        $queue = $schedule->days();

        return view('admin.instagram.index', [
            'reference' => $reference,
            'dryRun' => $publisher->isDryRun(),
            'post' => $post,
            'editing' => $editing,
            'blockers' => $blockers,
            'warnings' => $post === null || $editing !== null ? [] : $publishing->warnings($post),
            'preview' => $preview,
            'caption' => old('caption', $editing === null ? $preview['caption'] ?? '' : $editing->caption),
            'handle' => $editing === null ? $preview['handle'] ?? null : ($editing->photo_tag ?? $editing->collaborator),
            'photoItems' => $this->photoItems($preview['photos'] ?? [], $request->old('photos', $editing?->photo_keys)),
            'gatheringPicker' => $preview === null ? null : $this->gatheringPicker($collaborators, $post, $request->old('gatherings', $editing?->gathering_ids)),
            'gatheringsAuto' => $request->old() === [] ? $editing === null || $editing->gathering_ids === null : (bool) $request->old('gatherings_auto'),
            'readiness' => $post === null ? null : $readiness->evaluate($post),
            'suggestions' => $reference === '' ? $suggestions->list($request->boolean('refrescar')) : collect(),
            'batch' => $batch === [] ? [] : $schedule->review($batch),
            'schedule' => $schedule->settings(),
            'slots' => $schedule->slots(),
            'queue' => $queue,
            'queueDetails' => $this->queueDetails($queue->flatten(1), $readiness),
            'held' => $schedule->held(),
            'holdHours' => InstagramSchedule::HOLD_AFTER_HOURS,
            'nextSlot' => rescue(fn (): Carbon => $schedule->nextFreeSlot(), null, false),
            'removals' => InstagramPost::query()->awaitingRemoval()->with('pet')->oldest('published_at')->get(),
            'history' => InstagramPost::query()->whereNot('status', InstagramPostStatus::Scheduled)->with(['pet', 'user', 'collaborators.gathering'])->latest('id')->limit(30)->get(),
        ]);
    }

    /**
     * Frame one photo for the preview, asked by the page photo by photo so
     * a case with many photos never holds the page past the gateway's limit.
     */
    public function photo(Request $request, InstagramPetPublishing $publishing): JsonResponse
    {
        $this->authorize('system');

        $post = $publishing->find((string) $request->query('referencia'));
        $url = $post === null ? null : $publishing->framePhoto($post, (string) $request->query('key'));

        return $url === null
            ? response()->json(['message' => 'No se pudo preparar la foto.'], 404)
            : response()->json(['url' => $url]);
    }

    /**
     * Set a suggested case aside so it is not offered again.
     */
    public function dismiss(Request $request, InstagramPetPublishing $publishing, InstagramSuggestions $suggestions): RedirectResponse
    {
        $this->authorize('system');

        $post = $publishing->find((string) $request->input('reference'));

        if ($post === null) {
            return back()->withErrors(['reference' => 'No encontramos un aviso con esa referencia.']);
        }

        $suggestions->dismiss($post, $request->user());

        return redirect()
            ->route('admin.instagram.index')
            ->with('success', "{$post->petable->reference()} no se va a sugerir de nuevo.");
    }

    /**
     * Staff deleted the post by hand in the Instagram app.
     */
    public function removed(Request $request, InstagramPost $instagramPost): RedirectResponse
    {
        $this->authorize('system');

        $instagramPost->update(['removed_at' => now(), 'removed_by' => $request->user()->id]);

        activity()
            ->causedBy($request->user())
            ->performedOn($instagramPost->pet)
            ->withProperties(['instagram_post_id' => $instagramPost->id])
            ->log('Borró el caso de Instagram');

        return redirect()
            ->route('admin.instagram.index')
            ->with('success', 'Anotado: la publicación ya no está en Instagram.');
    }

    public function store(PublishInstagramPostRequest $request, InstagramPetPublishing $publishing, InstagramSchedule $schedule): RedirectResponse
    {
        $reference = (string) $request->validated('reference');
        $post = $publishing->find($reference);

        if ($post === null) {
            return back()->withErrors(['reference' => 'No encontramos un aviso con esa referencia.']);
        }

        $handle = (string) $request->validated('instagram_handle');
        $photoTag = $request->boolean('tag_on_photo') ? $handle : null;
        $collaborator = $request->boolean('invite_collaborator') ? $handle : null;

        try {
            if ($request->boolean('schedule')) {
                $at = $request->filled('scheduled_at') ? Carbon::parse((string) $request->validated('scheduled_at')) : $schedule->nextFreeSlot();

                $record = $publishing->schedule(
                    $post,
                    (string) $request->validated('caption'),
                    $request->user(),
                    $at,
                    pinned: $request->filled('scheduled_at'),
                    force: $request->boolean('force'),
                    photoTag: $photoTag,
                    collaborator: $collaborator,
                    photoKeys: $request->photoKeys(),
                    gatheringIds: $request->scheduledGatheringIds(),
                );

                return redirect()
                    ->route('admin.instagram.index')
                    ->withFragment('programadas')
                    ->with('success', "{$post->petable->reference()} quedó programado para el {$record->scheduled_for?->format('d/m H:i')}.");
            }

            $publishing->queue(
                $post,
                (string) $request->validated('caption'),
                $request->user(),
                $request->boolean('force'),
                photoTag: $photoTag,
                collaborator: $collaborator,
                photoKeys: $request->photoKeys(),
                gatheringIds: $request->gatheringIds(),
            );
        } catch (RuntimeException $exception) {
            return back()->withInput()->withErrors(['caption' => $exception->getMessage()]);
        }

        return redirect()
            ->route('admin.instagram.index')
            ->with('success', "{$post->petable->reference()} quedó en cola para publicarse en Instagram. Actualizá en unos segundos para ver el enlace.");
    }

    /**
     * The scheduled row the preview is editing, when asked for and still
     * waiting for its time.
     */
    private function editing(Request $request, LostPet|FoundPet|SeenPet $post): ?InstagramPost
    {
        $id = (int) $request->query('programada');

        if ($id === 0) {
            return null;
        }

        return InstagramPost::query()->scheduled()->whereKey($id)->where('pet_id', $post->petable->id)->first();
    }

    /**
     * Each scheduled case's thumbnail and what might make staff pull it: the
     * readiness problems, minus being scheduled itself.
     *
     * @param  Collection<int, InstagramPost>  $rows
     * @return array<int, array{thumbnail: ?string, notes: list<string>}>
     */
    private function queueDetails(Collection $rows, InstagramReadiness $readiness): array
    {
        $details = [];

        foreach ($rows as $row) {
            $post = $row->pet?->getPostModel();

            if (! $post instanceof LostPet && ! $post instanceof FoundPet && ! $post instanceof SeenPet) {
                $details[$row->id] = ['thumbnail' => null, 'notes' => ['El caso ya no tiene un aviso.']];

                continue;
            }

            $details[$row->id] = [
                'thumbnail' => $post->getThumbnailURL(),
                'notes' => array_values(array_filter(
                    $readiness->evaluate($post)->problems,
                    fn (string $problem): bool => $problem !== InstagramReadiness::ALREADY_SETTLED,
                )),
            ];
        }

        return $details;
    }

    /**
     * The gatherings offered as collaborators: every invitable one, ranked,
     * with the suggested ones (or the last submitted choice) selected.
     *
     * @return array{options: list<array{id: int, name: string, handle: string, reason: string, label: string, accept_rate: int, capped: bool}>, selected: list<int>, max: int}
     */
    private function gatheringPicker(InstagramCollaborators $collaborators, LostPet|FoundPet|SeenPet $post, mixed $previous): array
    {
        $options = array_map(fn (InstagramCollaboratorCandidate $candidate): array => $candidate->toArray(), $collaborators->options($post));
        $known = array_column($options, 'id');

        $selected = is_array($previous)
            ? array_values(array_filter(array_map('intval', $previous), fn (int $id): bool => in_array($id, $known, true)))
            : array_map(fn (InstagramCollaboratorCandidate $candidate): int => $candidate->gathering->id, $collaborators->suggest($post));

        return ['options' => $options, 'selected' => array_slice($selected, 0, InstagramCollaborators::MAX_GATHERINGS), 'max' => InstagramCollaborators::MAX_GATHERINGS];
    }

    /**
     * The photos for the picker: the ones to publish, in order, and the ones
     * set aside. When the form comes back with an error, the order and the
     * removals last submitted are kept.
     *
     * @param  array<string, array{key: string, url: ?string, thumbnail: string}>  $items
     * @return array{kept: list<array{key: string, url: ?string, thumbnail: string}>, removed: list<array{key: string, url: ?string, thumbnail: string}>}
     */
    private function photoItems(array $items, mixed $previousOrder): array
    {
        $kept = is_array($previousOrder)
            ? array_values(array_filter(array_map(fn ($key): ?array => $items[(string) $key] ?? null, $previousOrder)))
            : [];

        if ($kept === []) {
            return ['kept' => array_values($items), 'removed' => []];
        }

        $keptKeys = array_column($kept, 'key');

        return [
            'kept' => $kept,
            'removed' => array_values(array_filter($items, fn (array $item): bool => ! in_array($item['key'], $keptKeys, true))),
        ];
    }
}
