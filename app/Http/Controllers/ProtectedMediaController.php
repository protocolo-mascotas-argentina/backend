<?php

namespace App\Http\Controllers;

use App\Enums\MediaVisibility;
use App\Services\Media\MediaClassification;
use App\Services\Media\MediaGate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Serves media that is not public.
 *
 * Restricted images live on a disk with no public URL, so this is the only way
 * to read their bytes. Every request is checked against {@see MediaGate}, and a
 * viewer who is not allowed gets a 404 rather than a 403 — a 403 would confirm
 * that a particular pet has a hidden photo, which is itself worth hiding.
 */
class ProtectedMediaController extends Controller
{
    public function __construct(
        private readonly MediaGate $gate,
    ) {}

    public function __invoke(Request $request, Media $media, ?string $conversion = null): StreamedResponse
    {
        $conversion = $conversion === null || $conversion === 'original' ? '' : $conversion;

        if (! $this->allows($request, $media)) {
            abort(404);
        }

        if ($conversion !== '' && ! $media->hasGeneratedConversion($conversion)) {
            $conversion = '';
        }

        $disk = $conversion !== '' ? $media->conversions_disk : $media->disk;
        $path = $media->getPathRelativeToRoot($conversion);
        $filesystem = Storage::disk($disk);

        if (! $filesystem->exists($path)) {
            abort(404);
        }

        return $filesystem->response($path, $media->file_name, [
            'Content-Type' => $media->mime_type,
            'Cache-Control' => 'private, max-age=3600, no-transform',
            'X-Robots-Tag' => 'noindex, noimageindex',
        ]);
    }

    /**
     * A valid signature also opens the image, so links can be minted for people
     * who are not signed in — but never for staff-only material.
     */
    private function allows(Request $request, Media $media): bool
    {
        if ($this->gate->allows($media, $request->user())) {
            return true;
        }

        return $request->hasValidSignature()
            && MediaClassification::for($media)->visibility !== MediaVisibility::Staff;
    }
}
