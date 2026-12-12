<?php

namespace App\Services\Instagram;

use App\Enums\PetPostKind;
use App\Enums\ReputationLevel;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\Pet;
use App\Models\PostCheckin;
use App\Models\PostVelita;
use App\Models\SeenPet;
use App\Models\User;
use App\Services\Media\MediaClassification;
use App\Services\QuickPost\PostCompletion;
use App\Services\QuickSearch\PiiRedactor;
use App\Utils\Enums\PostStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Whether a case is mature enough to suggest for our Instagram account, judged
 * on what the post holds and whether someone answers, never on its age.
 *
 * Gates: active, the family has not said no, never sent before, enough public
 * photos of the animal, size and colour filled in (the matching engine and a
 * reader both need them), a zone or city, a holder not banned or restricted,
 * an e-mail that has not bounced and a sign of life within {@see LIFE_DAYS}
 * days, so followers are never sent to a family that no longer answers.
 *
 * Among cases that pass, the score orders the suggestions: more photos, fewer
 * gaps, a real description, photos a person has reviewed, a velita burning.
 */
class InstagramReadiness
{
    /**
     * A family silent for longer than this is not suggested.
     */
    public const LIFE_DAYS = 14;

    public const ALREADY_SETTLED = 'Ya se publicó, está en cola o se descartó.';

    /**
     * A lost case needs two photos to be recognised; a found or seen animal
     * is in front of someone, one clear photo is enough.
     */
    private const MIN_PHOTOS = ['lost' => 2, 'found' => 1, 'seen' => 1];

    private const MIN_DESCRIPTION = 40;

    public function __construct(
        private InstagramPhotos $photos,
        private PostCompletion $completion,
        private PiiRedactor $redactor,
    ) {}

    public function evaluate(LostPet|FoundPet|SeenPet $post): InstagramReadinessResult
    {
        /** @var Pet $pet */
        $pet = $post->petable;
        $problems = [];
        $notes = [];
        $score = 0;

        if ($post->status !== PostStatus::ACTIVE->value) {
            $problems[] = 'El aviso no está activo.';
        }

        if (! $post->allowsInstagram()) {
            $problems[] = $post->canBeOnInstagram() ? 'La familia pidió no publicarlo en Instagram.' : 'Es un aviso importado.';
        }

        if ($pet->instagramPosts()->whereIn('status', InstagramReadinessResult::SETTLED_STATUSES)->exists()) {
            $problems[] = self::ALREADY_SETTLED;
        }

        $photoCount = count($this->photos->sources($post));
        $minPhotos = self::MIN_PHOTOS[$post->kind()->value];

        if ($photoCount < $minPhotos) {
            $problems[] = $photoCount === 0
                ? 'No tiene fotos públicas del animal.'
                : "Tiene {$photoCount} foto pública del animal y hacen falta {$minPhotos}.";
        }

        $score += match (true) {
            $photoCount >= 3 => 25,
            $photoCount === 2 => 15,
            $photoCount === 1 => 5,
            default => 0,
        };

        if ($post instanceof LostPet || $post instanceof FoundPet) {
            $gaps = $this->completion->gaps($post);
            $essential = array_intersect($gaps, PostCompletion::ESSENTIAL);

            if ($essential !== []) {
                $problems[] = 'Le falta '.(in_array('size', $essential, true) ? 'el tamaño' : 'el color').' del animal.';
            }

            $score += max(0, 25 - 5 * count($gaps));

            if ($gaps !== []) {
                $notes[] = count($gaps).' dato(s) por completar';
            }
        } else {
            $score += 15;
        }

        if (blank($post->location->zone) && blank($post->location->city)) {
            $problems[] = 'No tiene zona ni localidad.';
        }

        $description = mb_strlen(trim($this->redactor->redact(strip_tags((string) $pet->description))));
        $score += $description >= 2 * self::MIN_DESCRIPTION ? 10 : ($description >= self::MIN_DESCRIPTION ? 5 : 0);

        if ($description < self::MIN_DESCRIPTION) {
            $notes[] = 'descripción corta';
        }

        if ($photoCount > 0 && $this->photosReviewed($pet)) {
            $score += 10;
            $notes[] = 'fotos revisadas';
        } elseif ($photoCount > 0) {
            $notes[] = 'fotos sin revisar';
        }

        $holder = $post->user;

        if ($holder instanceof User && ($holder->isBanned() || $holder->reputation_level === ReputationLevel::Restricted)) {
            $problems[] = 'La cuenta que publicó está suspendida o restringida.';
        }

        if ($holder instanceof User && ! $holder->hasVerifiedEmail()) {
            $problems[] = 'La cuenta que publicó todavía no confirmó su e-mail.';
        }

        if (! $this->hasReachableEmail($post)) {
            $problems[] = 'No tiene un e-mail que funcione.';
        }

        $lastSign = $this->lastSignOfLife($post);

        if ($lastSign === null || $lastSign->lt(now()->subDays(self::LIFE_DAYS))) {
            $problems[] = 'Nadie respondió ni movió el caso en los últimos '.self::LIFE_DAYS.' días.';
        } elseif ($lastSign->gt(now()->subDays(3))) {
            $score += 5;
        }

        if ($this->hasVelitaBurning($post)) {
            $score += 10;
            $notes[] = 'velita encendida';
        }

        if ($post->kind() === PetPostKind::Lost) {
            $score += 5;
        }

        return new InstagramReadinessResult($post, $problems === [], min(100, $score), $problems, $notes, $photoCount, $lastSign);
    }

    private function photosReviewed(Pet $pet): bool
    {
        $shots = $pet->publicPetShots();

        return $shots->isNotEmpty() && $shots->every(fn ($media): bool => MediaClassification::for($media)->isReviewed());
    }

    private function hasReachableEmail(LostPet|FoundPet|SeenPet $post): bool
    {
        return $this->isReachable($post->user) || $this->isReachable($post->contact);
    }

    private function isReachable(?Model $holder): bool
    {
        return $holder !== null
            && filled($holder->getAttribute('email'))
            && $holder->getAttribute('email_bounced_at') === null;
    }

    /**
     * The latest moment someone behind the case showed up: publishing,
     * renewing, a velita, a check-in answer or simply visiting the site.
     */
    private function lastSignOfLife(LostPet|FoundPet|SeenPet $post): ?Carbon
    {
        $signs = [
            $post->created_at,
            $post->bumped_at,
            $post->user?->last_seen,
            PostVelita::query()->where('post_type', $post->getMorphClass())->where('post_id', $post->id)->max('lit_at'),
            PostCheckin::query()->where('post_type', $post->getMorphClass())->where('post_id', $post->id)->max('responded_at'),
        ];

        $latest = collect($signs)
            ->filter()
            ->map(fn ($moment): Carbon => Carbon::parse($moment))
            ->sortDesc()
            ->first();

        return $latest instanceof Carbon ? $latest : null;
    }

    private function hasVelitaBurning(LostPet|FoundPet|SeenPet $post): bool
    {
        return ! $post instanceof SeenPet
            && PostVelita::query()->where('post_type', $post->getMorphClass())->where('post_id', $post->id)->where('burns_out_at', '>', now())->exists();
    }
}
