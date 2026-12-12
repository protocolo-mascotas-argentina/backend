<?php

namespace App\Services\MobileApp;

use App\Enums\SightingReview;
use App\Events\FormSubmitted;
use App\Http\Requests\MobileApp\StoreAppSightingRequest;
use App\Models\FormSubmission;
use App\Models\PetPostTombstone;
use App\Models\QuickSightseeing;
use App\Settings\MobileAppSettings;
use App\Utils\Enums\SightseeingVisibility;
use Exception;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\Laravel\Facades\Image;

/**
 * Seen cases sent from the phone app. Each becomes a quick sighting, the
 * same record the "Veo una mascota en la calle" form makes: staff review it
 * (AppSightingReview: only staff see it until approved, if reviewSightings),
 * unless a phone linked to a qualifying account co-signed it (AppSightingTrust):
 * then it goes out at once, credited to that account,
 * the photo analysis reads it and the sighting engine compares it with lost
 * posts. Nothing about the phone's owner comes with it: no account, no
 * contact, only the case, its photos and the key that signed them.
 *
 * A case is kept once per phone key: sending it again answers with the
 * sighting already kept.
 */
class AppSightings
{
    public const string FORM_ID = 'mm-app-sighting-v1';

    public const int DAILY_PER_IP = 30;

    public const int DAILY_PER_KEY = 15;

    public function __construct(private MobileAppSettings $settings, private AppStaff $links, private AppSightingTrust $trust) {}

    /**
     * @return array{sighting: QuickSightseeing|PetPostTombstone, created: bool}
     *
     * @throws ValidationException
     */
    public function submit(StoreAppSightingRequest $request): array
    {
        $case = $request->caseData();
        $authorKey = (string) $request->validated('au');

        $existing = $this->find($authorKey, (string) $case['id']);

        if ($existing !== null) {
            return ['sighting' => $existing, 'created' => false];
        }

        $archived = $this->findArchived($authorKey, (string) $case['id']);

        if ($archived !== null) {
            return ['sighting' => $archived, 'created' => false];
        }

        if (! $this->settings->acceptSightings) {
            throw ValidationException::withMessages(['case' => 'Por ahora no estamos recibiendo avistajes desde la app.']);
        }

        $this->guardRate('ip:'.$request->ip(), self::DAILY_PER_IP);
        $this->guardRate('key:'.$authorKey, self::DAILY_PER_KEY);

        $eventId = date('Ymd').'-QS-'.Str::random(20);
        $this->stagePhotos($eventId, $request->photos());

        // A linked phone co-signed (checked in the request): credited to its account, and out at once if it qualifies.
        $account = $request->filled('ak') ? $this->links->activeKey((string) $request->validated('ak'))?->user : null;
        $trusted = $account !== null && $this->trust->qualifies($account);
        $review = $this->settings->reviewSightings && ! $trusted;
        $reviewStatus = $review ? SightingReview::Pending : ($trusted ? SightingReview::Trusted : null);

        $sighting = DB::transaction(function () use ($case, $authorKey, $eventId, $request, $review, $reviewStatus, $account) {
            $formSubmission = FormSubmission::query()->create([
                'type' => 'QS',
                'form_id' => self::FORM_ID,
                'event_id' => $eventId,
                'payload' => json_encode($this->payloadFor($case), JSON_UNESCAPED_UNICODE),
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            return QuickSightseeing::query()->create([
                'form_submission_id' => $formSubmission->id,
                'seen_at' => $this->seenAt((string) $case['date']),
                'description' => trim((string) ($case['desc'] ?? '')),
                'gps_latitude' => $case['lat'] ?? null,
                'gps_longitude' => $case['lng'] ?? null,
                'manual_location' => $this->placeOf($case),
                'species' => $case['sp'] === 'C' ? 'CAT' : 'DOG',
                'gender' => $case['sex'],
                'visibility' => $review ? SightseeingVisibility::Admin : SightseeingVisibility::Auth,
                'app_author_key' => $authorKey,
                'app_case_id' => (string) $case['id'],
                'review_status' => $reviewStatus,
                'user_id' => $account?->id,
            ]);
        });

        RateLimiter::hit($this->rateKey('ip:'.$request->ip()), 86400);
        RateLimiter::hit($this->rateKey('key:'.$authorKey), 86400);

        event(new FormSubmitted($sighting->formSubmission));

        activity()
            ->performedOn($sighting->formSubmission)
            ->withProperties(['type' => 'info', 'event_id' => $eventId, 'app_case_id' => $sighting->app_case_id])
            ->log('mandó un avistaje desde la app');

        return ['sighting' => $sighting, 'created' => true];
    }

    /**
     * What the app reads back: whether staff have linked it to a post yet,
     * and where it stands in the review window (null if it never went in).
     *
     * @return array{id: int, status: string, review: string|null}
     */
    public function status(QuickSightseeing|PetPostTombstone $sighting): array
    {
        if ($sighting instanceof PetPostTombstone) {
            return [
                'id' => (int) $sighting->quick_sightseeing_id,
                'status' => 'archived',
                'review' => null,
            ];
        }

        return [
            'id' => $sighting->id,
            'status' => $sighting->isLinked() ? 'linked' : 'received',
            'review' => $sighting->review_status?->value,
        ];
    }

    /**
     * Sightings of that key among the ids the phone holds, archived ones
     * (pruned seen posts) answering from their tombstone.
     *
     * @param  list<int>  $ids
     * @return list<array{id: int, status: string, review: string|null}>
     */
    public function statuses(string $authorKey, array $ids): array
    {
        $live = QuickSightseeing::query()
            ->where('app_author_key', $authorKey)
            ->whereIn('id', $ids)
            ->get()
            ->map(fn (QuickSightseeing $sighting): array => $this->status($sighting));

        $archived = PetPostTombstone::query()
            ->where('app_author_key', $authorKey)
            ->whereIn('quick_sightseeing_id', $ids)
            ->get()
            ->map(fn (PetPostTombstone $tombstone): array => $this->status($tombstone));

        return $live->concat($archived)->values()->all();
    }

    private function findArchived(string $authorKey, string $caseId): ?PetPostTombstone
    {
        return PetPostTombstone::query()
            ->where('app_author_key', $authorKey)
            ->where('app_case_id', $caseId)
            ->whereNotNull('quick_sightseeing_id')
            ->first();
    }

    private function find(string $authorKey, string $caseId): ?QuickSightseeing
    {
        return QuickSightseeing::query()
            ->where('app_author_key', $authorKey)
            ->where('app_case_id', $caseId)
            ->first();
    }

    /**
     * The day the phone gives, at the time it was sent when that is today
     * and at noon otherwise: the app keeps the day, not the hour.
     */
    private function seenAt(string $date): Carbon
    {
        $day = Carbon::createFromFormat('Y-m-d', $date);

        return $day->isToday() ? now() : $day->setTime(12, 0);
    }

    /**
     * Zone, locality and province, as far as the column the processing
     * copies into `locations.zone` allows.
     *
     * @param  array<string, mixed>  $case
     */
    private function placeOf(array $case): ?string
    {
        $parts = array_values(array_filter(array_map(
            fn ($part) => trim((string) $part),
            [$case['zone'] ?? null, $case['city'] ?? null, $case['state'] ?? null],
        )));

        return $parts === [] ? null : Str::limit(implode(', ', $parts), QuickSightseeing::MANUAL_LOCATION_MAX_LENGTH, '');
    }

    /**
     * The form's own keys where they exist, then the traits the phone
     * recorded, for staff to read beside the photos.
     *
     * @param  array<string, mixed>  $case
     * @return array<string, mixed>
     */
    private function payloadFor(array $case): array
    {
        return array_filter([
            'source' => 'mm-mobile',
            'app_case_id' => (string) $case['id'],
            'pet_species' => $case['sp'] === 'C' ? 'CAT' : 'DOG',
            'pet_gender' => $case['sex'],
            'description' => trim((string) ($case['desc'] ?? '')),
            'seen_at' => (string) $case['date'],
            'gps_latitude' => $case['lat'] ?? null,
            'gps_longitude' => $case['lng'] ?? null,
            'manual_location' => $this->placeOf($case),
            'location_state' => $case['state'] ?? null,
            'location_city' => $case['city'] ?? null,
            'location_zone' => $case['zone'] ?? null,
            'pet_size' => $case['size'] ?? null,
            'pet_coat_length' => $case['coat'] ?? null,
            'pet_coat_pattern' => $case['pat'] ?? null,
            'pet_coat_colors' => $case['colors'] ?? null,
            'pet_breed' => $case['breed'] ?? null,
            'pet_neutered' => $case['neu'] ?? null,
            'pet_eyes_color' => $case['eyes'] ?? null,
            'pet_eyes_color_2' => $case['eyes2'] ?? null,
            'pet_tail_length' => $case['tail'] ?? null,
            'collar' => $case['collar'] ?? null,
            'collar_color' => $case['collarHex'] ?? null,
            'idtag' => $case['idtag'] ?? null,
        ], fn ($value) => $value !== null && $value !== '' && $value !== []);
    }

    /**
     * The phone's photos, as JPEGs in the folder the quick sighting form
     * uses, where staff screens and the photo analysis look for them.
     *
     * @param  list<UploadedFile>  $files
     *
     * @throws ValidationException
     */
    private function stagePhotos(string $eventId, array $files): void
    {
        $disk = Storage::disk('public');

        foreach ($files as $index => $file) {
            try {
                $image = Image::decode($file)->orient();
                $image->scaleDown(width: 1200);
                $encoded = (string) $image->encode(new JpegEncoder(quality: 85));
            } catch (Exception) {
                throw ValidationException::withMessages(['photos' => 'No pudimos leer una de las fotos. Probá con otra.']);
            }

            $disk->put('uploads/'.$eventId.'/photo_'.($index + 1).'_'.time().'.jpg', $encoded);
        }
    }

    /**
     * @throws ValidationException
     */
    private function guardRate(string $key, int $max): void
    {
        if (RateLimiter::tooManyAttempts($this->rateKey($key), $max)) {
            throw ValidationException::withMessages(['case' => 'Mandaste muchos avistajes hoy. Probá de nuevo mañana.']);
        }
    }

    private function rateKey(string $key): string
    {
        return 'app-sighting-submit:'.$key;
    }
}
