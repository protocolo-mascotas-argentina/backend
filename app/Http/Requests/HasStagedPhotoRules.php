<?php

namespace App\Http\Requests;

use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Validator;

trait HasStagedPhotoRules
{
    /**
     * Every listed photo must still be staged under the form's event id, and
     * each one must be a different file: the same picture twice only pads the
     * count without showing the animal from another angle.
     */
    protected function validateStagedPhotos(Validator $validator): void
    {
        $disk = Storage::disk('public');
        $eventId = $this->input('event_id');
        $photos = (array) $this->input('uploaded_photos', []);
        $seenHashes = [];

        foreach ($photos as $name) {
            if (! is_string($name) || ! preg_match('/^photo_[a-f0-9]{32}\.jpg$/', $name)) {
                continue;
            }

            $path = 'uploads/'.$eventId.'/'.$name;

            if (! $disk->exists($path)) {
                $validator->errors()->add('uploaded_photos', 'Una de las fotos ya no está disponible. Volvé a subirla.');

                return;
            }

            $hash = md5((string) $disk->get($path));

            if (isset($seenHashes[$hash])) {
                $validator->errors()->add('uploaded_photos', 'Subiste la misma foto más de una vez. Cada foto tiene que ser distinta.');

                return;
            }

            $seenHashes[$hash] = true;
        }
    }
}
