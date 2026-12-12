<?php

namespace App\Http\Controllers;

use App\Actions\ResolveSightingCoordinates;
use App\Events\FormSubmitted;
use App\Http\Requests\SeenDogRequest;
use App\Jobs\ProcessFormSubmissionJob;
use App\Models\FormSubmission;
use App\Services\Forms\FormTimingService;
use App\Utils\Animals\AnimalConfig;
use App\Utils\Animals\Breeds;
use App\Utils\Enums\Species;
use App\Utils\SEO\SEOManager;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Intervention\Image\Laravel\Facades\Image;

class SeenDogsController extends Controller
{
    public function __construct(
        private SEOManager $seoManager,
        private AnimalConfig $animalConfig,
        private Breeds $breeds
    ) {
        $seoManager->apply('🐶🔵📋 Formulario Canino Avistado', asset('/storage/site/opengraph/formulario-ca.png'));
    }

    public function create(Request $request, FormTimingService $formTiming)
    {
        $eventId = date('Ymd').'-SD-'.Str::random(20);
        $formTiming->start($eventId);

        $breeds = $this->breeds->getValues(Species::DOG);
        $coatColors = $this->animalConfig->getValue('dogs', 'colors.coat');
        $eyesColors = $this->animalConfig->getValue('dogs', 'colors.eyes');

        return view('forms.seen.dogs.form', [
            'eventId' => $eventId,
            'breeds' => $breeds,
            'coatColors' => $coatColors,
            'eyesColors' => $eyesColors,
        ]);
    }

    public function store(SeenDogRequest $request, ResolveSightingCoordinates $coordinateResolver, FormTimingService $formTiming)
    {
        $eventId = $request->get('event_id');

        $userId = $request->user()->id;

        $formSubmission = FormSubmission::updateOrCreate([
            'event_id' => $eventId,
        ], [
            'type' => 'SD',
            'form_id' => 'seen-dog-v1',
            'payload' => json_encode($request->except(['_token', 'photo-front'])),
            'user_id' => $userId,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            ...$formTiming->attributesFor($eventId, $request->input('step_timings')),
        ]);

        event(new FormSubmitted($formSubmission));

        ProcessFormSubmissionJob::dispatch($formSubmission)->onQueue('form-processing');

        if ($request->hasFile('photo-front') && $request->file('photo-front')->isValid()) {
            $file = $request->file('photo-front');
            $image = Image::decode($file);

            $coordinates = $coordinateResolver->execute(
                $request->input('gps_latitude'),
                $request->input('gps_longitude'),
                $file->getPathname()
            );

            logger()->info('GPS DATA: '.serialize($coordinates));

            $image->scaleDown(width: 1200);

            $fileName = time().'_'.pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME).'.jpg';
            $folder = 'storage/uploads/'.$eventId;

            if (! File::isDirectory(public_path($folder))) {
                File::makeDirectory(public_path($folder), 0755, true);
            }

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
            ->log('cargó un formulario de avistaje de canino');

        return response()->json(['status' => 'OK', 'redirect' => route('submissions.complete', ['token' => $formSubmission->event_id])]);
    }
}
