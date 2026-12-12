<?php

namespace App\Http\Controllers;

use App\Actions\ResolveSightingCoordinates;
use App\Http\Requests\SeenPetRequest;
use App\Models\FormSubmission;
use App\Services\Forms\FormTimingService;
use App\Utils\SEO\SEOManager;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Intervention\Image\Laravel\Facades\Image;

class SeenPetsController extends Controller
{
    public function __construct(private SEOManager $seoManager)
    {
        $seoManager->apply('📸🐾🇦🇷🔵 Dar Aviso de Mascota Suelta Avistada', asset('/storage/site/opengraph/formulario-ma.jpg'));
    }

    public function create(Request $request, FormTimingService $formTiming)
    {
        $eventId = date('Ymd').'-SP-'.Str::random(20);
        $formTiming->start($eventId);

        return view('forms.seen.pets.form', [
            'eventId' => $eventId,
        ]);
    }

    public function store(SeenPetRequest $request, ResolveSightingCoordinates $coordinateResolver, FormTimingService $formTiming)
    {
        $eventId = $request->get('event_id');

        $userId = $request->user()->id;

        $formSubmission = FormSubmission::updateOrCreate([
            'event_id' => $eventId,
        ], [
            'type' => 'SP',
            'form_id' => 'seen-pet-v1',
            'payload' => json_encode($request->except(['_token', 'photo-front'])),
            'user_id' => $userId,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            ...$formTiming->attributesFor($eventId, $request->input('step_timings')),
        ]);

        if ($request->hasFile('photo-front') && $request->file('photo-front')->isValid()) {
            $file = $request->file('photo-front');
            $image = Image::decode($file)->orient();

            $coordinates = $coordinateResolver->execute(
                $request->input('gps_latitude'),
                $request->input('gps_longitude'),
                $file->getPathname()
            );

            logger()->info('GPS DATA: '.serialize($coordinates));

            // Store the original file as original.jpg
            $originalFileName = 'original.jpg';
            $folder = 'storage/uploads/'.$eventId;

            if (! File::isDirectory(public_path($folder))) {
                File::makeDirectory(public_path($folder), 0755, true);
            }

            $originalFilePath = $folder.'/'.$originalFileName;

            try {
                $file->move(public_path($folder), $originalFileName);
                logger()->info('Original file saved successfully: '.$originalFilePath);
            } catch (Exception $e) {
                logger()->error('Error saving original file: '.$e->getMessage());

                return back()->with('error', 'No pudimos adjuntar la foto original.');
            }

            // Resize the image
            $image->scaleDown(width: 1200);

            $fileName = time().'_'.pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME).'.jpg';
            $filePath = $folder.'/'.$fileName;

            try {
                $image->save(public_path($filePath), quality: 85);
                logger()->info('File saved successfully: '.$filePath);
            } catch (Exception $e) {
                logger()->error('Error saving file: '.$e->getMessage());

                return back()->with('error', 'No pudimos adjuntar la foto.');
            }
        }

        activity()
            ->causedBy(auth()->user())
            ->performedOn($formSubmission)
            ->withProperties([
                'type' => 'info',
                'event_id' => $formSubmission->event_id,
            ])
            ->log('cargó un formulario de avistaje de mascota');

        return response()->json(['status' => 'OK', 'redirect' => route('submissions.complete', ['token' => $formSubmission->event_id])]);
    }
}
