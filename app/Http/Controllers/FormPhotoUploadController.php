<?php

namespace App\Http\Controllers;

use App\Utils\Enums\FormType;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\Encoders\JpegEncoder;
use Intervention\Image\Laravel\Facades\Image;

class FormPhotoUploadController extends Controller
{
    private const FILENAME_REGEX = '/^photo_[a-f0-9]{32}\.jpg$/';

    private const DISK = 'public';

    public function store(Request $request, string $eventId): JsonResponse
    {
        if (! $this->eventIdAllowed($request, $eventId)) {
            return response()->json(['error' => 'invalid_event_id'], 403);
        }

        $maxKilobytes = (int) config('biz.form_photos.max_size_mb') * 1024;

        $request->validate([
            'photo' => 'required|file|image|mimes:jpeg,jpg,png,webp|max:'.$maxKilobytes,
        ]);

        $file = $request->file('photo');

        if (! $file->isValid()) {
            return response()->json(['error' => 'invalid_file'], 422);
        }

        $disk = Storage::disk(self::DISK);
        $folder = 'uploads/'.$eventId;

        if (! $disk->exists($folder)) {
            $disk->makeDirectory($folder);
        }

        if ($this->countStagedPhotos($folder) >= $this->maxPhotosFor($eventId)) {
            return response()->json(['error' => 'max_photos_reached'], 422);
        }

        $name = 'photo_'.bin2hex(random_bytes(16)).'.jpg';

        try {
            $image = Image::decode($file);
            $image->scaleDown(width: 1600);
            $encoded = (string) $image->encode(new JpegEncoder(quality: 85));
        } catch (Exception $e) {
            logger()->error('Upload resize failed: '.$e->getMessage());

            return response()->json(['error' => 'processing_failed'], 500);
        }

        if ($this->isAlreadyStaged($folder, $encoded)) {
            return response()->json([
                'error' => 'duplicate_photo',
                'message' => 'Esa foto ya está cargada. Cada foto tiene que ser distinta.',
            ], 422);
        }

        $disk->put($folder.'/'.$name, $encoded);

        return response()->json([
            'name' => $name,
            'url' => $disk->url($folder.'/'.$name),
        ]);
    }

    public function destroy(Request $request, string $eventId, string $name): JsonResponse
    {
        if (! $this->eventIdAllowed($request, $eventId)) {
            return response()->json(['error' => 'invalid_event_id'], 403);
        }

        if (! preg_match(self::FILENAME_REGEX, $name)) {
            return response()->json(['error' => 'invalid_name'], 422);
        }

        $disk = Storage::disk(self::DISK);
        $path = 'uploads/'.$eventId.'/'.$name;

        if ($disk->exists($path)) {
            $disk->delete($path);
        }

        return response()->json(['status' => 'ok']);
    }

    private function eventIdAllowed(Request $request, string $eventId): bool
    {
        if (! preg_match('/^[0-9]{8}-[A-Z]{2,3}-[A-Za-z0-9]{20}$/', $eventId)) {
            return false;
        }

        $allowed = (array) $request->session()->get('form_event_ids', []);

        return in_array($eventId, $allowed, true);
    }

    private function countStagedPhotos(string $folder): int
    {
        $files = Storage::disk(self::DISK)->files($folder);
        $photos = array_filter($files, function ($f) {
            return (bool) preg_match(self::FILENAME_REGEX, basename($f));
        });

        return count($photos);
    }

    /**
     * The same picture re-encodes to the same bytes, so comparing against the
     * staged files catches a photo picked twice.
     */
    private function isAlreadyStaged(string $folder, string $encoded): bool
    {
        $disk = Storage::disk(self::DISK);
        $hash = md5($encoded);

        foreach ($disk->files($folder) as $file) {
            if (preg_match(self::FILENAME_REGEX, basename($file)) && md5((string) $disk->get($file)) === $hash) {
                return true;
            }
        }

        return false;
    }

    /**
     * How many photos this form is allowed to stage.
     *
     * The event id carries the form that minted it (`20260828-CD-…`), which is
     * the only thing the upload endpoint knows about its caller. An IDM asks
     * for many angles of one animal; a case asks for the few the family managed
     * to take.
     */
    private function maxPhotosFor(string $eventId): int
    {
        $code = explode('-', $eventId)[1] ?? '';

        $isCredential = in_array($code, [
            FormType::CREDENTIAL_DOG->value,
            FormType::CREDENTIAL_CAT->value,
        ], true);

        return $isCredential
            ? (int) config('biz.credential.photos.max', config('biz.form_photos.max'))
            : (int) config('biz.form_photos.max');
    }
}
