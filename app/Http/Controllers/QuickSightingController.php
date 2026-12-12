<?php

namespace App\Http\Controllers;

use App\Enums\QuickSightingFunnelStep;
use App\Events\FormSubmitted;
use App\Http\Requests\QuickSightingRequest;
use App\Jobs\ProcessQuickSightseeingJob;
use App\Models\FormSubmission;
use App\Models\QuickSightseeing;
use App\Models\SeenPet;
use App\Services\Forms\FormTimingService;
use App\Services\QuickSighting\GuestSightingClaim;
use App\Services\QuickSighting\SightingFunnel;
use App\Settings\QuickSightingSettings;
use App\Utils\Enums\SightseeingVisibility;
use App\Utils\EXIF\GPS\GPSExtractor;
use App\Utils\SEO\SEOManager;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Intervention\Image\Laravel\Facades\Image;

class QuickSightingController extends Controller
{
    public function __construct(private SEOManager $seoManager)
    {
        $seoManager->apply('📸🐾 Veo una mascota en la calle', asset('/storage/site/opengraph/formulario-ma.jpg'));
    }

    public function create(Request $request, FormTimingService $formTiming, QuickSightingSettings $settings)
    {
        $eventId = date('Ymd').'-QS-'.Str::random(20);
        $formTiming->start($eventId);

        return view('quick-sighting.form', [
            'eventId' => $eventId,
            'googleMapsApiKey' => config('services.google.apikey-js'),
            'liveFollowup' => $settings->liveFollowupV2,
        ]);
    }

    public function store(
        QuickSightingRequest $request,
        GPSExtractor $gpsExtractor,
        FormTimingService $formTiming,
        SightingFunnel $funnel,
        GuestSightingClaim $guestClaim,
        QuickSightingSettings $settings,
    ) {
        $eventId = $request->get('event_id');
        $user = $request->user();
        $userId = $user?->id;

        $formSubmission = FormSubmission::updateOrCreate([
            'event_id' => $eventId,
        ], [
            'type' => 'QS',
            'form_id' => 'quick-sighting-v1',
            'payload' => json_encode($request->except('_token', 'photos')),
            'user_id' => $userId,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            ...$formTiming->attributesFor($eventId, $request->input('step_timings')),
        ]);

        $quickSightseeing = QuickSightseeing::updateOrCreate(
            ['form_submission_id' => $formSubmission->id],
            [
                'seen_at' => $request->filled('seen_at') ? Carbon::parse($request->get('seen_at')) : now(),
                'description' => $request->get('description', ''),
                'gps_latitude' => $request->get('gps_latitude'),
                'gps_longitude' => $request->get('gps_longitude'),
                'gps_accuracy' => $request->get('gps_accuracy'),
                'manual_location' => $request->get('manual_location'),
                'species' => $request->get('pet_species', 'DOG'),
                'gender' => $request->get('pet_gender', 'U'),
                'is_injured' => $request->boolean('pet_injured'),
                'can_hold_soon' => $request->boolean('can_hold_soon'),
                'holder_name' => $request->boolean('can_hold_soon') ? $request->input('holder_name') : null,
                'holder_phone' => $request->boolean('can_hold_soon') ? $request->input('holder_phone') : null,
                'visibility' => SightseeingVisibility::Auth,
                'user_id' => $userId,
            ]
        );

        if ($user !== null && $quickSightseeing->holder_phone !== null && blank($user->phone)) {
            $user->forceFill(['phone' => $quickSightseeing->holder_phone])->save();
        }

        event(new FormSubmitted($formSubmission));

        $funnel->record($quickSightseeing, QuickSightingFunnelStep::Submitted);

        if ($userId === null && $settings->liveFollowupV2) {
            $guestClaim->remember($quickSightseeing);
        }

        // Create folder for uploads
        $folder = 'storage/uploads/'.$eventId;
        if (! File::isDirectory(public_path($folder))) {
            File::makeDirectory(public_path($folder), 0755, true);
        }

        // Handle multiple photos
        if ($request->hasFile('photos')) {
            $photoFiles = $request->file('photos');

            foreach ($photoFiles as $index => $file) {
                if ($file->isValid()) {
                    $image = Image::decode($file)->orient();

                    // Try to extract GPS from photo EXIF
                    try {
                        $gpsData = $gpsExtractor->getGPS($file->getPathname());
                        logger()->info("GPS DATA from photo {$index}: ".serialize($gpsData));
                    } catch (Exception $e) {
                        logger()->warning("Failed to retrieve GPS DATA from photo {$index}: {$e->getMessage()}");
                    }

                    // Resize the image
                    $image->scaleDown(width: 1200);

                    $fileName = 'photo_'.($index + 1).'_'.time().'.jpg';
                    $filePath = $folder.'/'.$fileName;

                    try {
                        $image->save(public_path($filePath), quality: 85);
                        logger()->info("Photo {$index} saved successfully: ".$filePath);
                    } catch (Exception $e) {
                        logger()->error("Error saving photo {$index}: ".$e->getMessage());
                    }
                }
            }
        }

        if ($userId && (! $quickSightseeing->isLinked() || $quickSightseeing->linked_post_type === SeenPet::class)) {
            ProcessQuickSightseeingJob::dispatch($quickSightseeing);
        }

        $properties = [
            'type' => 'info',
            'event_id' => $formSubmission->event_id,
        ];

        if ($request->filled('gps_latitude') && $request->filled('gps_longitude')) {
            $properties['latitude'] = $request->get('gps_latitude');
            $properties['longitude'] = $request->get('gps_longitude');
        }

        if ($request->filled('manual_location')) {
            $properties['manual_location'] = $request->get('manual_location');
        }

        activity()
            ->causedBy($user)
            ->performedOn($formSubmission)
            ->withProperties($properties)
            ->log('cargó un avistamiento rápido de mascota');

        return response()->json([
            'status' => 'OK',
            'message' => '¡Avistamiento reportado con éxito!',
            'redirect' => route('submissions.complete', ['token' => $formSubmission->event_id]),
        ]);
    }
}
