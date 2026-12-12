<?php

namespace App\Jobs;

use App\Contracts\ResolvesZoneSponsor;
use App\Jobs\Concerns\ThrottledByEmailBudget;
use App\Mail\PetSearchReminderDigest;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Services\Journey\BuildJourneyDigest;
use App\Services\Sponsors\PlacementCatalog;
use App\Services\Sponsors\SponsorPlacementView;
use App\Services\Sponsors\ZoneResolver;
use App\Utils\Enums\PostStatus;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

class SendPetSearchReminderJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels, ThrottledByEmailBudget;

    /**
     * @param  array<int, array{type:string,id:int}>  $postRefs
     */
    public function __construct(
        public string $recipientEmail,
        public string $contactName,
        public array $postRefs,
    ) {}

    public function handle(BuildJourneyDigest $journeyDigest, ZoneResolver $zoneResolver, ResolvesZoneSponsor $sponsors): void
    {
        $posts = collect($this->postRefs)
            ->map(fn (array $postRef): ?array => $this->resolvePostPayload($postRef, $journeyDigest))
            ->filter()
            ->values();

        if ($posts->isEmpty()) {
            return;
        }

        Mail::to($this->recipientEmail)->send(new PetSearchReminderDigest(
            contactName: $this->contactName,
            posts: $posts,
            sponsor: $this->resolveSponsor($zoneResolver, $sponsors),
        ));
    }

    /**
     * One sponsor block per digest, taken from the zone of the first post the
     * digest is about. A digest with no canonical zone carries no sponsor.
     */
    protected function resolveSponsor(ZoneResolver $zoneResolver, ResolvesZoneSponsor $sponsors): ?SponsorPlacementView
    {
        $post = $this->resolvePost($this->postRefs[0] ?? []);
        $zone = $zoneResolver->resolveForLocation($post?->location);

        return $zone === null
            ? null
            : $sponsors->resolve($zone, PlacementCatalog::ALERT_DIGEST_FOOTER);
    }

    /**
     * @param  array{type:string,id:int}  $postRef
     * @return array<string, mixed>|null
     */
    protected function resolvePostPayload(array $postRef, BuildJourneyDigest $journeyDigest): ?array
    {
        $post = $this->resolvePost($postRef);

        if ($post === null || $post->status !== PostStatus::ACTIVE->value) {
            return null;
        }

        $petName = $post->pet_name ?: ($post->petable?->name ?? 'tu mascota');
        $isLost = $post instanceof LostPet;
        $journey = $journeyDigest->forPost($post);

        if ($journey !== null) {
            $journeyDigest->markEmailed($journey['steps']);
        }

        return [
            'journey' => $journey,
            'type' => $isLost ? 'lost' : 'found',
            'pet_name' => $petName,
            'thumbnail_url' => $post->getThumbnailURL(),
            'is_expired' => $post->expires_at?->isPast() ?? false,
            'renew_url' => URL::temporarySignedRoute(
                $isLost ? 'lost-pet.renew' : 'found-pet.renew',
                now()->addDays(30),
                ['pet' => $post->petable_id]
            ),
            'reunited_url' => route('pet.action.reunited.create', ['pet' => $post->petable_id]),
            'secondary_url' => URL::temporarySignedRoute(
                $isLost ? 'lost-pet.desist' : 'found-pet.adopted',
                now()->addDays(30),
                ['pet' => $post->petable_id]
            ),
            'secondary_label' => 'Contarnos qué pasó',
        ];
    }

    /**
     * @param  array{type:string,id:int}  $postRef
     */
    protected function resolvePost(array $postRef): LostPet|FoundPet|null
    {
        $query = match ($postRef['type'] ?? null) {
            'lost' => LostPet::query(),
            'found' => FoundPet::query(),
            default => null,
        };

        if ($query === null) {
            return null;
        }

        return $query->with(['user', 'petable', 'contact', 'location'])->find($postRef['id']);
    }
}
