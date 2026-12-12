<?php

namespace App\Models;

use App\Utils\Enums\MeetupAudience;
use App\Utils\Enums\MeetupModality;
use App\Utils\Enums\MeetupStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\AsEnumCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * A "charla": an organizational meeting for rescuers, transits and volunteers
 * to learn how to use the platform. Unrelated to pet posts.
 *
 * Guests only see a teaser (title, date, modality, city, attendee count);
 * the details need a login, and the WhatsApp group and call links need an RSVP.
 *
 * @property Carbon $starts_at
 * @property Carbon $ends_at
 * @property MeetupModality $modality
 * @property MeetupStatus $status
 * @property Collection<int, MeetupAudience>|null $audiences
 */
class Meetup extends Model implements HasMedia
{
    use HasFactory;
    use InteractsWithMedia;
    use SoftDeletes;

    /**
     * Editing any of these on a published charla emails everyone who signed up.
     *
     * @var list<string>
     */
    public const LOGISTICS_FIELDS = [
        'starts_at',
        'duration_minutes',
        'modality',
        'venue_name',
        'address',
        'city',
        'province',
        'maps_url',
        'virtual_url',
    ];

    protected $fillable = [
        'slug',
        'title',
        'summary',
        'description',
        'host_name',
        'starts_at',
        'duration_minutes',
        'modality',
        'venue_name',
        'address',
        'city',
        'province',
        'maps_url',
        'virtual_url',
        'whatsapp_url',
        'capacity',
        'audiences',
        'status',
        'published_at',
        'cancelled_at',
        'cancellation_reason',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'duration_minutes' => 'integer',
            'capacity' => 'integer',
            'modality' => MeetupModality::class,
            'status' => MeetupStatus::class,
            'audiences' => AsEnumCollection::of(MeetupAudience::class),
            'published_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Meetup $meetup): void {
            if (empty($meetup->slug)) {
                $meetup->slug = static::uniqueSlug($meetup->title);
            }
        });

        static::saving(function (Meetup $meetup): void {
            $meetup->ends_at = $meetup->starts_at->copy()->addMinutes($meetup->duration_minutes);
        });
    }

    public static function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'charla';
        $slug = $base;
        $count = 1;

        while (static::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.++$count;
        }

        return $slug;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * @return BelongsToMany<User, $this>
     */
    public function attendees(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'meetup_attendees')->withTimestamps();
    }

    /**
     * The sign-ups as rows, with when each person signed up.
     *
     * @return HasMany<MeetupAttendee, $this>
     */
    public function registrations(): HasMany
    {
        return $this->hasMany(MeetupAttendee::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Charlas anyone may find: published or cancelled, never drafts.
     */
    public function scopeListed(Builder $query): Builder
    {
        return $query->whereIn('status', [MeetupStatus::Published, MeetupStatus::Cancelled]);
    }

    /**
     * Not over yet, including the one happening right now.
     */
    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->where('ends_at', '>', now());
    }

    public function scopePast(Builder $query): Builder
    {
        return $query->where('ends_at', '<=', now());
    }

    public function isDraft(): bool
    {
        return $this->status === MeetupStatus::Draft;
    }

    public function isPublished(): bool
    {
        return $this->status === MeetupStatus::Published;
    }

    public function isCancelled(): bool
    {
        return $this->status === MeetupStatus::Cancelled;
    }

    public function hasStarted(): bool
    {
        return now()->greaterThanOrEqualTo($this->starts_at);
    }

    public function hasEnded(): bool
    {
        return now()->greaterThanOrEqualTo($this->ends_at);
    }

    public function attendeeCount(): int
    {
        return $this->attendees_count ?? $this->attendees()->count();
    }

    public function isFull(): bool
    {
        return $this->capacity !== null && $this->attendeeCount() >= $this->capacity;
    }

    public function remainingSeats(): ?int
    {
        return $this->capacity === null ? null : max(0, $this->capacity - $this->attendeeCount());
    }

    /**
     * Signing up and backing out are both allowed until the charla starts.
     */
    public function acceptsRsvpChanges(): bool
    {
        return $this->isPublished() && ! $this->hasStarted();
    }

    public function hasAttendee(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        if ($this->relationLoaded('attendees')) {
            return $this->attendees->contains('id', $user->id);
        }

        return $this->attendees()->whereKey($user->id)->exists();
    }

    public function canBeDeleted(): bool
    {
        return $this->isDraft() || $this->attendeeCount() === 0;
    }

    /**
     * @return list<string>
     */
    public function audienceValues(): array
    {
        return $this->audiences?->map(fn (MeetupAudience $audience): string => $audience->value)->values()->all() ?? [];
    }

    public function descriptionHtml(): string
    {
        return $this->description ? \Markdown::convert($this->description)->getContent() : '';
    }

    /**
     * "Martes 24 de noviembre, 19:00 a 20:30 hs"
     */
    public function scheduleLabel(): string
    {
        return Str::ucfirst($this->starts_at->translatedFormat('l j \d\e F'))
            .', '.$this->starts_at->format('H:i').' a '.$this->ends_at->format('H:i').' hs';
    }

    public function shortDateLabel(): string
    {
        return $this->starts_at->translatedFormat('j M').' · '.$this->starts_at->format('H:i').' hs';
    }

    /**
     * The only location detail a guest gets.
     */
    public function placeLabel(): ?string
    {
        if (! $this->modality->hasVenue()) {
            return null;
        }

        $place = collect([$this->city, $this->province])->filter()->unique()->implode(', ');

        return $place === '' ? null : $place;
    }

    /**
     * Full venue for people allowed to see it: "Centro Cultural — Mitre 123 — Rosario, Santa Fe".
     */
    public function venueLabel(): string
    {
        return collect([$this->venue_name, $this->address, $this->placeLabel()])->filter()->implode(' — ');
    }

    public function coverUrl(string $conversion = 'card'): ?string
    {
        return $this->getFirstMediaUrl('cover', $conversion) ?: null;
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('cover')
            ->useDisk('public')
            ->singleFile()
            ->acceptsMimeTypes(['image/jpeg', 'image/png', 'image/webp']);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('card')
            ->nonQueued()
            ->fit(Fit::Crop, 1200, 630)
            ->format('jpg')
            ->quality(85);
    }
}
