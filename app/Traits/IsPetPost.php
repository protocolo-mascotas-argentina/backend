<?php

namespace App\Traits;

use App\Contracts\PetPost;
use App\Enums\PetPostKind;
use App\Models\Contact;
use App\Models\Conversation;
use App\Models\Location;
use App\Models\Message;
use App\Models\Pet;
use App\Models\ReunitedPet;
use App\Models\User;
use App\Utils\Enums\PostStatus;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * Everything the three pet post kinds do identically: who reported the case,
 * where it happened, and how to get a picture out of it.
 *
 * The picture lookup is the reason this trait exists. Photos live in two places
 * — Media Library for recent posts, `/storage/uploads/{token}/` for older ones —
 * and the fallback chain was copied per model, so a post kind could silently
 * lose the Media Library branch and serve nothing.
 *
 * @see PetPost
 */
trait IsPetPost
{
    abstract public function kind(): PetPostKind;

    public function occurredAtColumn(): string
    {
        return $this->kind()->dateColumn();
    }

    public function occurredAt(): ?Carbon
    {
        return $this->{$this->occurredAtColumn()};
    }

    public function getThumbnailUrlAttribute(): ?string
    {
        return $this->getThumbnailURL();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * The person who reported the case.
     */
    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class, 'contact_id');
    }

    /**
     * Where the pet was lost, found or seen.
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_id');
    }

    public function reunitedPet(): BelongsTo
    {
        return $this->belongsTo(ReunitedPet::class);
    }

    /**
     * The pet this post is about: a {@see Pet}.
     */
    public function petable(): MorphTo
    {
        return $this->morphTo();
    }

    public function messages(): MorphMany
    {
        return $this->morphMany(Message::class, 'messageable');
    }

    /**
     * Inbox threads opened about this post, legacy one-way messages included.
     */
    public function conversations(): MorphMany
    {
        return $this->morphMany(Conversation::class, 'subject');
    }

    public function getThumbnailURL(): ?string
    {
        if ($this->petable && $this->petable->hasInvalidPhoto()) {
            return $this->getInvalidPhotoPlaceholder();
        }

        $mediaUrl = $this->getPrimaryMediaUrl('thumb');
        if ($mediaUrl !== null) {
            return $mediaUrl;
        }

        $thumbPath = 'public/uploads/'.$this->token.'/thumb.jpg';

        if (Storage::exists($thumbPath)) {
            return asset('storage/'.str_replace('public/', '', $thumbPath));
        }

        return $this->getPictureURL();
    }

    public function getPictureURL(): ?string
    {
        if ($this->petable && $this->petable->hasInvalidPhoto()) {
            return $this->getInvalidPhotoPlaceholder();
        }

        $mediaUrl = $this->getPrimaryMediaUrl('optimized');
        if ($mediaUrl !== null) {
            return $mediaUrl;
        }

        $filePath = $this->getPictureFile();

        if ($filePath) {
            $relativePath = str_replace(storage_path('app/public/'), '', $filePath);

            return asset('storage/'.$relativePath);
        }

        return null;
    }

    /**
     * @return array<int, string>
     */
    public function getGalleryURLs(string $conversion = ''): array
    {
        if ($this->petable && $this->petable->hasInvalidPhoto()) {
            return array_filter([$this->getInvalidPhotoPlaceholder()]);
        }

        if ($this->petable) {
            $urls = $this->petable->publicPhotos()
                ->map(fn ($media) => $conversion !== '' ? $media->getUrl($conversion) : $media->getUrl())
                ->filter()
                ->values()
                ->all();

            if (! empty($urls)) {
                return $urls;
            }
        }

        $single = $this->getPictureURL();

        return $single ? [$single] : [];
    }

    public function getPictureFile(): ?string
    {
        $directoryPath = storage_path("app/public/uploads/{$this->token}");

        $optimizedPath = $directoryPath.'/optimized.jpg';

        if (file_exists($optimizedPath)) {
            return $optimizedPath;
        }

        $files = glob($directoryPath.'/*.jpg');

        return ! empty($files) ? reset($files) : null;
    }

    public function getPicturePath(): ?string
    {
        return $this->getPictureFile();
    }

    public function getPrivacyLevel(): int
    {
        return $this->privacy_level ?? 3;
    }

    /**
     * Contact details are only ever shown on a live post. Level 1 is open,
     * level 2 asks the viewer to be signed in, level 3 is staff only.
     */
    public function shouldDisplayContactInfo(): bool
    {
        return ($this->status === PostStatus::ACTIVE->value) &&
               ($this->privacy_level == 1 ||
                $this->privacy_level == 2 && auth()->user() ||
                auth()->user()?->can('view pet'));
    }

    private function getPrimaryMediaUrl(string $conversion = ''): ?string
    {
        if (! $this->petable) {
            return null;
        }

        $media = $this->petable->primaryPublicPhoto();

        if (! $media) {
            return null;
        }

        $url = $conversion !== '' ? $media->getUrl($conversion) : $media->getUrl();

        return $url ?: null;
    }

    private function getInvalidPhotoPlaceholder(): string
    {
        return 'data:image/svg+xml;base64,'.base64_encode('
        <svg xmlns="http://www.w3.org/2000/svg" width="300" height="300" viewBox="0 0 300 300">
            <rect width="300" height="300" fill="#e5e7eb"/>
            <g transform="translate(150, 150)">
                <circle r="40" fill="#9ca3af" opacity="0.5"/>
                <path d="M-15,-5 L-15,-15 L15,-15 L15,-5 M-10,0 L-10,15 M0,0 L0,15 M10,0 L10,15"
                      stroke="#6b7280" stroke-width="3" fill="none"/>
            </g>
            <text x="150" y="220" font-family="Arial, sans-serif" font-size="16"
                  fill="#6b7280" text-anchor="middle">Foto no válida</text>
        </svg>
        ');
    }
}
