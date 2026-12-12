<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FormSubmission;
use Illuminate\Http\Request;

class FindPostController extends Controller
{
    public function __construct()
    {
        // ...
    }

    public function index()
    {
        return view('admin.post.find');
    }

    public function execute(Request $request)
    {
        $token = $request->get('token');

        $formSubmission = FormSubmission::where('event_id', $token)->first();

        if (is_null($formSubmission)) {
            return redirect()->back()->withErrors(['token' => 'No se encontró publicación con el código indicado.']);
        }

        $post = $formSubmission->reportable;

        $pet = $post->petable;

        if (is_null($pet)) {
            return redirect()->back()->withErrors(['token' => 'Se encontró una publicación pero los datos de mascota no están disponibles. Reportar al administrador.']);
        }

        return redirect()->route('pet.profile', ['pet' => $pet]);
    }
}
