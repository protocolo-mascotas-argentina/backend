<?php

namespace App\Http\Controllers;

use App\Models\FormSubmission;
use App\Models\FoundPet;
use App\Models\LostPet;
use App\Models\SeenPet;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\Request;

class SubmissionsController extends Controller
{
    public function index(Request $request)
    {
        $formSubmissions = FormSubmission::with(['reportable' => fn (MorphTo $morphTo) => $morphTo->morphWith([
            LostPet::class => ['petable'],
            FoundPet::class => ['petable'],
            SeenPet::class => ['petable'],
        ])])
            ->orderBy('created_at', 'desc')
            ->simplePaginate(9);

        return view('submissions.index', [
            'formSubmissions' => $formSubmissions,
        ]);
    }
}
