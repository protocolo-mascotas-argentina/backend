<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReunitedDogRequest;
use App\Models\FormSubmission;
use App\Services\Forms\FormTimingService;
use App\Services\Process\ProcessReunitedDog;
use App\Utils\Enums\FormType;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Intervention\Image\Laravel\Facades\Image;

class ReunitedDogsController extends Controller
{
    public function index(Request $request)
    {
        // ...
    }

    public function create(Request $request, FormTimingService $formTiming)
    {
        $eventId = date('Ymd').'-RD-'.Str::random(20);
        $formTiming->start($eventId);

        return view('forms.reunited.dogs.form', [
            'eventId' => $eventId,
        ]);
    }

    public function store(ReunitedDogRequest $request, ProcessReunitedDog $processReunitedDog, FormTimingService $formTiming)
    {
        $eventId = $request->get('event_id');

        $userId = auth()->user()?->id;

        $formSubmission = FormSubmission::updateOrCreate([
            'event_id' => $eventId,
        ], [
            'type' => FormType::REUNITED_DOG->value,
            'form_id' => 'reunited-dog-v1',
            'payload' => json_encode($request->except(['_token', 'photo-front'])),
            'user_id' => $userId,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            ...$formTiming->attributesFor($eventId, $request->input('step_timings')),
        ]);

        if ($request->hasFile('photo-front') && $request->file('photo-front')->isValid()) {
            $file = $request->file('photo-front');
            $image = Image::decode($file);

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

        $processReunitedDog->execute($formSubmission);

        activity()
            ->causedBy(auth()->user())
            ->performedOn($formSubmission)
            ->withProperties([
                'type' => 'info',
                'event_id' => $formSubmission->event_id,
            ])
            ->log('cargó un formulario de reencuentro de canino');

        return response()->json(['status' => 'OK', 'redirect' => route('submissions.index')]);
    }
}
