<?php

namespace App\Services\Instagram;

use App\Enums\InstagramPostStatus;
use App\Enums\InstagramScheduleOrigin;
use App\Enums\NotificationType;
use App\Jobs\PublishInstagramPostJob;
use App\Models\FoundPet;
use App\Models\InstagramPost;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\SeenPet;
use App\Models\User;
use App\Services\Notifications\UserNotifier;
use App\Utils\Enums\PostStatus;
use App\Utils\Instagram\InstagramHandle;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

/**
 * Every rule for sending one case to our Instagram account, shared by the
 * admin page and the console command: which post a reference names, what
 * stops it (closed, already out, no usable photo), the preview, and the
 * publishing itself with its record in instagram_posts.
 *
 * A closed post or a case already out can be forced; a family that said
 * no, an imported post, a post without a public photo of the animal or an
 * unconfigured account cannot. The family's own account is named only with
 * their consent.
 */
class InstagramPetPublishing
{
    public function __construct(
        private InstagramPublisher $publisher,
        private InstagramCaption $caption,
        private InstagramPhotos $photos,
        private InstagramCollaborators $collaborators,
        private UserNotifier $notifier,
    ) {}

    public function find(?string $reference): LostPet|FoundPet|SeenPet|null
    {
        $post = Pet::query()->whereReference($reference)->first()?->getPostModel();

        return $post instanceof LostPet || $post instanceof FoundPet || $post instanceof SeenPet ? $post : null;
    }

    public function lastOut(Pet $pet): ?InstagramPost
    {
        return InstagramPost::query()->where('pet_id', $pet->id)->out()->latest('id')->first();
    }

    /**
     * Reasons a force overrides.
     *
     * @return array<int, string>
     */
    public function warnings(LostPet|FoundPet|SeenPet $post): array
    {
        $warnings = [];

        if ($post->status !== PostStatus::ACTIVE->value) {
            $warnings[] = 'El aviso no está activo.';
        }

        $last = $this->lastOut($post->petable);

        if ($last !== null) {
            $warnings[] = match ($last->status) {
                InstagramPostStatus::Pending => 'Ya hay una publicación de este caso en cola.',
                InstagramPostStatus::Scheduled => 'Este caso ya está programado para el '.$last->scheduled_for?->format('d/m/Y H:i').'.',
                default => 'Este caso ya se publicó en Instagram el '.$last->published_at?->format('d/m/Y H:i').'.',
            };
        }

        return $warnings;
    }

    /**
     * Reasons nothing overrides.
     *
     * @return array<int, string>
     */
    public function blockers(LostPet|FoundPet|SeenPet $post): array
    {
        $blockers = [];

        if (! $this->publisher->isConfigured()) {
            $blockers[] = 'La cuenta de Instagram no está configurada (INSTAGRAM_PUBLISHING_ACCOUNT_ID / _ACCESS_TOKEN).';
        }

        if (! $post->canBeOnInstagram()) {
            $blockers[] = 'Es un aviso importado: no tenemos derecho a difundirlo.';
        } elseif (! $post->allowsInstagram()) {
            $blockers[] = 'La familia pidió no publicar el caso en Instagram.';
        }

        if ($this->photos->sources($post) === []) {
            $blockers[] = 'El caso no tiene ninguna foto pública del animal.';
        }

        return $blockers;
    }

    /**
     * The suggested caption and the framed photos exactly as they would go
     * out, framing them all now (for the console).
     *
     * @return array{caption: string, handle: ?string, photo_urls: array<string, string>}
     */
    public function preview(LostPet|FoundPet|SeenPet $post): array
    {
        return [
            'caption' => $this->caption->build($post),
            'handle' => $this->caption->mentionableHandle($post),
            'photo_urls' => $this->photos->prepare($post->petable, $this->photos->sources($post)),
        ];
    }

    /**
     * The same preview for the admin page, without framing anything: each
     * photo carries its framed URL when already made, or a thumbnail to show
     * while the page asks for it ({@see framePhoto()}).
     *
     * @return array{caption: string, handle: ?string, photos: array<string, array{key: string, url: ?string, thumbnail: string}>}
     */
    public function lightPreview(LostPet|FoundPet|SeenPet $post): array
    {
        $sources = $this->photos->sources($post);
        $thumbnails = $this->photos->thumbnails($post);
        $this->photos->prune($post->petable, $sources);

        $photos = [];

        foreach ($sources as $key => $source) {
            $photos[$key] = [
                'key' => $key,
                'url' => $this->photos->framedUrl($post->petable, $key, $source),
                'thumbnail' => $thumbnails[$key] ?? '',
            ];
        }

        return [
            'caption' => $this->caption->build($post),
            'handle' => $this->caption->mentionableHandle($post),
            'photos' => $photos,
        ];
    }

    /**
     * Frame one photo of the case for the preview; null when the key names no
     * public photo of it or the file cannot be read.
     */
    public function framePhoto(LostPet|FoundPet|SeenPet $post, string $key): ?string
    {
        $source = $this->photos->sources($post)[$key] ?? null;

        return $source === null ? null : $this->photos->frame($post->petable, $key, $source);
    }

    /**
     * Record the attempt and queue it. Throws when something stops it.
     *
     * @param  list<string>|null  $photoKeys  photos kept on the preview, in order; null means all
     * @param  list<int>  $gatheringIds  gatherings invited to share it
     */
    public function queue(LostPet|FoundPet|SeenPet $post, string $caption, ?User $user, bool $force = false, ?string $photoTag = null, ?string $collaborator = null, ?array $photoKeys = null, array $gatheringIds = []): InstagramPost
    {
        $record = $this->record($post, $caption, $user, $force, $photoTag, $collaborator, $photoKeys, $gatheringIds);

        PublishInstagramPostJob::dispatch($record);

        return $record;
    }

    /**
     * Record the case in the posting queue: caption and photos frozen as
     * given, gatherings picked when it goes out unless staff chose them.
     * A case already scheduled can never be scheduled twice, even forced.
     *
     * @param  list<string>|null  $photoKeys
     * @param  list<int>|null  $gatheringIds  null picks them when it goes out
     */
    public function schedule(LostPet|FoundPet|SeenPet $post, string $caption, ?User $user, Carbon $at, bool $pinned = false, bool $force = false, ?string $photoTag = null, ?string $collaborator = null, ?array $photoKeys = null, ?array $gatheringIds = null, ?InstagramScheduleOrigin $origin = null): InstagramPost
    {
        if ($this->lastOut($post->petable)?->status === InstagramPostStatus::Scheduled) {
            throw new RuntimeException('Este caso ya está programado.');
        }

        return $this->record($post, $caption, $user, $force, $photoTag, $collaborator, $photoKeys, $gatheringIds ?? [], [
            'status' => InstagramPostStatus::Scheduled,
            'scheduled_for' => $at,
            'schedule_pinned' => $pinned,
            'schedule_origin' => $origin,
            'gathering_ids' => $gatheringIds === null ? null : array_values(array_unique(array_map('intval', $gatheringIds))),
        ]);
    }

    /**
     * Change what a scheduled case will say and show, until it goes out.
     *
     * @param  list<string>|null  $photoKeys
     * @param  list<int>|null  $gatheringIds  null picks them when it goes out
     */
    public function reviseScheduled(InstagramPost $record, string $caption, ?string $photoTag, ?string $collaborator, ?array $photoKeys, ?array $gatheringIds): InstagramPost
    {
        $post = $record->pet->getPostModel();

        if ($record->status !== InstagramPostStatus::Scheduled || (! $post instanceof LostPet && ! $post instanceof FoundPet && ! $post instanceof SeenPet)) {
            throw new RuntimeException('Esta publicación ya no está programada.');
        }

        $values = $this->checkedValues($post, $photoTag, $collaborator, $photoKeys, $gatheringIds ?? []);

        $record->update([
            'caption' => trim($caption),
            'photo_keys' => $values['photo_keys'],
            'photo_tag' => $values['photo_tag'],
            'collaborator' => $values['collaborator'],
            'gathering_ids' => $gatheringIds === null ? null : array_values(array_unique(array_map('intval', $gatheringIds))),
        ]);

        return $record;
    }

    /**
     * Record the attempt and publish it now, for the console.
     */
    public function publishNow(LostPet|FoundPet|SeenPet $post, string $caption, ?User $user, bool $force = false, ?string $photoTag = null, ?string $collaborator = null): InstagramPost
    {
        return $this->publish($this->record($post, $caption, $user, $force, $photoTag, $collaborator));
    }

    /**
     * Send a recorded attempt to Instagram and write down how it went.
     */
    public function publish(InstagramPost $record): InstagramPost
    {
        if ($record->status !== InstagramPostStatus::Pending) {
            return $record;
        }

        try {
            $post = $record->pet->getPostModel();

            if (! $post instanceof LostPet && ! $post instanceof FoundPet && ! $post instanceof SeenPet) {
                throw new RuntimeException('El caso ya no tiene un aviso.');
            }

            if (! $post->allowsInstagram()) {
                throw new RuntimeException('La familia pidió no publicar el caso en Instagram.');
            }

            $urls = $this->photos->prepare($record->pet, $this->photos->select($this->photos->sources($post), $record->photo_keys));

            if ($urls === []) {
                throw new RuntimeException($record->photo_keys === null
                    ? 'No se pudo preparar ninguna foto.'
                    : 'Las fotos elegidas ya no están disponibles.');
            }

            $result = $this->publisher->publishWithCollaborators(
                array_values($urls),
                $record->caption,
                $record->photo_tag,
                $record->collaborator === null ? [] : [$record->collaborator],
                $this->collaborators->handlesFor($record),
            );
            $mediaId = $result->mediaId;
        } catch (Throwable $exception) {
            $record->update(['status' => InstagramPostStatus::Failed, 'error' => mb_substr($exception->getMessage(), 0, 2000)]);
            $this->collaborators->cancel($record);

            return $record;
        }

        $record->update([
            'status' => InstagramPostStatus::Published,
            'media_id' => $mediaId,
            'photos' => count($urls),
            'permalink' => rescue(fn (): ?string => $this->publisher->permalink($mediaId), null, false),
            'published_at' => now(),
            'error' => null,
        ]);

        $this->collaborators->sent($record, $result->droppedCollaboratorsError);
        $this->tellTheFamily($record, $post);

        activity()
            ->causedBy($record->user)
            ->performedOn($record->pet)
            ->withProperties(['instagram_post_id' => $record->id, 'media_id' => $mediaId, 'forced' => $record->forced])
            ->log('Publicó el caso en Instagram');

        return $record;
    }

    /**
     * The bell to everyone running the case: their pet is on our Instagram.
     */
    private function tellTheFamily(InstagramPost $record, LostPet|FoundPet|SeenPet $post): void
    {
        $people = $post instanceof SeenPet ? collect([$post->user])->filter() : $post->managers();
        $name = filled($record->pet->name) ? $record->pet->name : null;

        foreach ($people as $person) {
            rescue(fn (): bool => $this->notifier->send(
                $person,
                NotificationType::InstagramShared,
                'Compartimos tu caso en Instagram',
                $name === null
                    ? 'Publicamos el caso '.$record->pet->reference().' en la cuenta de Instagram de Misión Mascota.'
                    : "Publicamos el caso de {$name} en la cuenta de Instagram de Misión Mascota.",
                $record->permalink ?? route('pet.profile', $record->pet),
            ), false);
        }
    }

    /**
     * @param  list<string>|null  $photoKeys
     * @param  list<int>  $gatheringIds
     * @param  array<string, mixed>  $schedule  status and time for a scheduled row; gatherings then wait for it to go out
     */
    private function record(LostPet|FoundPet|SeenPet $post, string $caption, ?User $user, bool $force, ?string $photoTag, ?string $collaborator, ?array $photoKeys = null, array $gatheringIds = [], array $schedule = []): InstagramPost
    {
        $blockers = $this->blockers($post);
        $warnings = $this->warnings($post);

        if ($blockers !== [] || (! $force && $warnings !== [])) {
            throw new RuntimeException(implode(' ', array_merge($blockers, $force ? [] : $warnings)));
        }

        $values = $this->checkedValues($post, $photoTag, $collaborator, $photoKeys, $gatheringIds);

        return DB::transaction(function () use ($post, $user, $caption, $force, $warnings, $values, $gatheringIds, $schedule): InstagramPost {
            $record = InstagramPost::create($schedule + [
                'pet_id' => $post->petable->id,
                'user_id' => $user?->id,
                'status' => InstagramPostStatus::Pending,
                'caption' => trim($caption),
                'photo_keys' => $values['photo_keys'],
                'forced' => $force && $warnings !== [],
                'photo_tag' => $values['photo_tag'],
                'collaborator' => $values['collaborator'],
            ]);

            if ($record->status === InstagramPostStatus::Pending) {
                $this->collaborators->plan($record, $post, $gatheringIds);
            }

            return $record;
        });
    }

    /**
     * The photo choice and handles as they will be stored, or why not.
     *
     * @param  list<string>|null  $photoKeys
     * @param  list<int>  $gatheringIds
     * @return array{photo_keys: list<string>|null, photo_tag: ?string, collaborator: ?string}
     */
    private function checkedValues(LostPet|FoundPet|SeenPet $post, ?string $photoTag, ?string $collaborator, ?array $photoKeys, array $gatheringIds): array
    {
        if ($photoKeys !== null) {
            $photoKeys = array_keys($this->photos->select($this->photos->sources($post), $photoKeys));

            if ($photoKeys === []) {
                throw new RuntimeException('Elegí al menos una foto para publicar.');
            }
        }

        $photoTag = InstagramHandle::normalize($photoTag);
        $collaborator = InstagramHandle::normalize($collaborator);
        $familyHandle = InstagramHandle::normalize($post->contact->instagram);

        if ($familyHandle !== null && in_array($familyHandle, [$photoTag, $collaborator], true) && ! $post->allowsInstagramMention()) {
            throw new RuntimeException('La familia no autorizó que mencionemos su cuenta de Instagram.');
        }

        if (count(array_unique($gatheringIds)) > InstagramCollaborators::MAX_GATHERINGS) {
            throw new RuntimeException('Se pueden invitar hasta '.InstagramCollaborators::MAX_GATHERINGS.' agrupaciones por publicación.');
        }

        return ['photo_keys' => $photoKeys, 'photo_tag' => $photoTag, 'collaborator' => $collaborator];
    }
}
