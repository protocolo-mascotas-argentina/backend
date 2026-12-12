<?php

namespace App\Services\PhotoLookup;

use App\Enums\PhotoLookupStatus;
use App\Jobs\RunPhotoLookupJob;
use App\Models\PhotoLookup;
use App\Models\User;
use App\Services\Extension\ExtensionAllowance;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\Laravel\Facades\Image;

/**
 * Starts a "buscar por foto" search, from the web form or the browser
 * extension: checks the allowance, stores the photos and queues the run. A
 * search that cannot start leaves nothing behind. The extension spends its
 * own free daily credits first ({@see ExtensionAllowance}).
 */
class StartPhotoLookup
{
    public function __construct(
        private PhotoLookupQuota $quota,
        private ExtensionAllowance $extension,
    ) {}

    /**
     * @param  array{species: string, gender: string, description: ?string, source_url?: ?string}  $draft
     * @param  array<int, UploadedFile>  $files
     *
     * @throws PhotoLookupRefused when the allowance is used up or no photo can be read
     */
    public function start(User $user, array $draft, array $files, string $channel = 'web'): PhotoLookup
    {
        $free = $channel === ExtensionAllowance::KEY && $this->extension->covers($user);

        if (! $free && ! $this->quota->allows($user)) {
            $refused = PhotoLookupRefused::limitReached();

            throw $channel === ExtensionAllowance::KEY ? $refused->afterFreeCredits($this->extension->dailyCredits()) : $refused;
        }

        $lookup = PhotoLookup::create([
            'user_id' => $user->getKey(),
            'free_allowance' => $free ? ExtensionAllowance::KEY : null,
            'species' => $draft['species'],
            'gender' => $draft['gender'],
            'description' => $draft['description'],
            'source_url' => $draft['source_url'] ?? null,
            'status' => PhotoLookupStatus::Queued,
            'images' => [],
        ]);

        $images = collect($files)
            ->map(fn (UploadedFile $file): ?string => $this->storeImage($lookup, $file))
            ->filter()
            ->values()
            ->all();

        if ($images === []) {
            $lookup->delete();

            throw PhotoLookupRefused::unreadablePhotos();
        }

        $lookup->update(['images' => $images]);

        RunPhotoLookupJob::dispatch($lookup);

        activity()
            ->causedBy($user)
            ->performedOn($lookup)
            ->withProperties(['type' => 'info', 'channel' => $channel, 'free_allowance' => $lookup->free_allowance])
            ->log('hizo una búsqueda por foto');

        return $lookup;
    }

    private function storeImage(PhotoLookup $lookup, UploadedFile $file): ?string
    {
        try {
            $image = Image::decode($file);
            $image->scaleDown(width: 1600);
            $encoded = (string) $image->encode(new JpegEncoder(quality: 85));
        } catch (\Throwable $e) {
            logger()->warning("Photo lookup {$lookup->getKey()} could not decode an upload: ".$e->getMessage());

            return null;
        }

        $path = PhotoLookup::directoryFor($lookup->getKey()).'/photo_'.bin2hex(random_bytes(16)).'.jpg';
        Storage::disk(PhotoLookup::DISK)->put($path, $encoded);

        return $path;
    }
}
