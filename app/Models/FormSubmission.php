<?php

namespace App\Models;

use App\Services\QuickPost\QuickPostPublisher;
use App\Utils\Enums\FormType;
use App\Utils\Enums\Gender;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Jenssegers\Agent\Agent;

/**
 * @property int $id
 * @property string $type
 * @property int $form_id
 * @property string $event_id
 * @property string|array $payload JSON or array of data specific to the form submission
 * @property int|null $user_id null for anonymous submissions
 * @property-read User|null $user Relationship to the user who made the submission
 * @property-read ?Model $reportable Polymorphic relationship, can be LostPet, FoundPet, etc.; null until the submission is processed.
 *
 * @method BelongsTo user() Returns the associated user
 * @method MorphTo reportable() Returns the polymorphic relationship
 *
 * @property int $process_count
 * @property \Illuminate\Support\Carbon|null $form_started_at
 * @property int|null $fill_seconds
 * @property array<string, int>|null $step_seconds
 */
class FormSubmission extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'type',
        'form_id',
        'event_id',
        'payload',
        'user_id',
        'ip_address',
        'user_agent',
        'form_started_at',
        'fill_seconds',
        'step_seconds',
    ];

    private ?array $payloadCache = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'form_started_at' => 'datetime',
            'step_seconds' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reportable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * Human readable name of the form behind this submission.
     */
    public function typeLabel(): string
    {
        return FormType::tryFrom((string) $this->type)?->label() ?? (string) $this->type;
    }

    /**
     * @return HasOne<QuickSightseeing, $this>
     */
    public function quickSightseeing(): HasOne
    {
        return $this->hasOne(QuickSightseeing::class);
    }

    public function parsedAgent(): Agent
    {
        $agent = new Agent;
        $agent->setUserAgent($this->user_agent);

        return $agent;
    }

    public function getPayload(): array
    {
        if ($this->payloadCache === null) {
            $this->payloadCache = json_decode($this->payload, true);
        }

        return $this->payloadCache;
    }

    public function setPayloadKey(string $key, $value): void
    {
        $payload = json_decode($this->payload, true);

        $payload[$key] = $value;

        $this->payload = json_encode($payload);
    }

    /**
     * Whether it came from the quick lost/found form rather than a wizard.
     */
    public function isQuickPost(): bool
    {
        return str_starts_with((string) $this->form_id, QuickPostPublisher::FORM_ID_PREFIX);
    }

    /**
     * Writing the raw column has to drop the decoded copy, otherwise anything
     * reading the payload later in the same request gets the stale version.
     */
    public function setPayloadAttribute($value): void
    {
        $this->attributes['payload'] = $value;
        $this->payloadCache = null;
    }

    public function fromPayload(string $key)
    {
        if ($this->payloadCache === null) {
            $this->payloadCache = json_decode($this->payload, true);
        }

        return $this->payloadCache[$key] ?? null;
    }

    public function getThumbnailURL(): ?string
    {
        $eventId = $this->event_id;

        $directoryPath = 'public/uploads/'.$eventId;

        $files = Storage::files($directoryPath);

        $jpgFiles = array_filter($files, function ($file) {
            return strtolower(substr($file, -4)) === '.jpg';
        });

        if (! empty($jpgFiles)) {
            $firstJpgFile = reset($jpgFiles);

            $publicPath = str_replace('public/', '', $firstJpgFile);

            return asset('storage/'.$publicPath);
        }

        return null;
    }

    public function getStory(): string
    {
        $petName = $this->fromPayload('pet_name');
        $petBreed = $this->fromPayload('pet_breed');
        $petGender = $this->fromPayload('pet_gender');
        $day = $this->fromPayload('day');
        $month = $this->fromPayload('month');
        $year = $this->fromPayload('year');
        $street = $this->fromPayload('location_street');
        $number = $this->fromPayload('location_number');
        $extra = $this->fromPayload('location_extra');
        $zone = $this->fromPayload('location_zone');
        $city = $this->fromPayload('location_city');
        $state = $this->fromPayload('location_state');
        $postalCode = $this->fromPayload('location_postal_code');

        try {
            $date = Carbon::parse("{$year}-{$month}-{$day}");
        } catch (Exception $e) {
            $date = Carbon::now();
        }
        $dateReadable = $date->translatedFormat('l d F Y');
        $dateDiff = $date->diffForHumans();

        $fullAddress = "{$zone} ($postalCode) ciudad de {$city}, {$state}";

        $story = '';

        if ($this->type === FormType::LOST_DOG->value || $this->type === FormType::REUNITED_DOG->value) {
            $story .= "{$petName}";
        }

        if (! empty($petBreed)) {
            $story .= " es {$petBreed}";
        }

        if ($petGender === Gender::MALE->value) {
            $story .= ' (macho)';
        }
        if ($petGender === Gender::FEMALE->value) {
            $story .= ' (hembra)';
        }
        if ($petGender === Gender::UNDETERMINED->value) {
            $story .= ' (sexo indeterminado)';
        }

        if ($this->type == FormType::LOST_DOG->value) {
            $story .= ' se perdió ';
        }

        if ($this->type == FormType::FOUND_DOG->value) {
            $story .= ' se encontró ';
        }

        if ($this->type == FormType::REUNITED_DOG->value) {
            $story .= ' ya se reunió con su familia. ';
        }

        if ($this->type == FormType::LOST_DOG->value || $this->type == FormType::FOUND_DOG->value) {
            $story .= " el {$dateReadable} ($dateDiff) cerca de {$fullAddress}.";
        }

        return strip_tags(trim($story));
    }

    public function getArea(): ?string
    {
        $zone = $this->fromPayload('location_zone');
        $city = $this->fromPayload('location_city');
        $state = $this->fromPayload('location_state');
        $postalCode = $this->fromPayload('location_postal_code');

        if (empty(trim($zone.$city.$state.$postalCode))) {
            return '';
        }

        $fullAddress = "{$zone} ($postalCode) {$city}, {$state}";

        return strip_tags($fullAddress);
    }

    public function getSimilarURL(): ?string
    {
        $reportable = $this?->reportable;
        if (! is_null($reportable)) {
            if ($reportable instanceof LostPet) {
                return route('similar-found.index', $reportable);
            }
            if ($reportable instanceof FoundPet) {
                return route('similar-lost.index', $reportable);
            }
        }

        return null;
    }

    public function getFacebookURL(): ?string
    {
        return $this->fromPayload('link_facebook');
    }

    public function getInstagramURL(): ?string
    {
        return $this->fromPayload('link_instagram');
    }

    public function getOtherURL(): ?string
    {
        return $this->fromPayload('link_other');
    }

    /**
     * The post this submission was turned into, typed to the three post models.
     */
    public function casePost(): LostPet|FoundPet|SeenPet|null
    {
        $post = $this->reportable;

        return $post instanceof LostPet || $post instanceof FoundPet || $post instanceof SeenPet ? $post : null;
    }

    /**
     * The pet behind the post this submission was turned into, if any.
     */
    public function casePet(): ?Pet
    {
        $pet = $this->casePost()?->petable;

        return $pet instanceof Pet ? $pet : null;
    }

    /**
     * Whether this submission comes from a dog or cat form, as opposed to one
     * that covers any pet, so its species can be corrected.
     */
    public function hasSpecies(): bool
    {
        return FormType::tryFrom((string) $this->type)?->species() !== null;
    }

    public function isProcessed(): bool
    {
        return ! is_null($this->reportable_id);
    }

    public function isStructured(): bool
    {
        return ! is_null($this?->reportable?->petable);
    }

    public function getPetId(): ?int
    {
        return $this->reportable?->petable?->id;
    }

    public function increaseCount(): int
    {
        $this->increment('process_count');

        return $this->process_count;
    }

    public function __toString()
    {
        return "FORM:{$this->event_id}";
    }
}
