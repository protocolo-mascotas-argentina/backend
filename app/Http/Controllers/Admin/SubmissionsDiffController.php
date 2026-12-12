<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FormSubmission;
use Illuminate\Http\Request;

class SubmissionsDiffController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('compare form submissions');

        return view('admin.submissions.diff.index');
    }

    public function compare(Request $request)
    {
        $this->authorize('compare form submissions');

        $token1 = $request->get('token1');
        $token2 = $request->get('token2');

        $formSubmission1 = FormSubmission::withTrashed()->where('event_id', $token1)->first();
        $formSubmission2 = FormSubmission::withTrashed()->where('event_id', $token2)->first();

        $errors = [];

        if (is_null($formSubmission1)) {
            $errors['token1'] = 'El código de formulario 1 no existe.';
        }
        if (is_null($formSubmission2)) {
            $errors['token2'] = 'El código de formulario 2 no existe.';
        }

        if (! empty($errors)) {
            return redirect()->back()->withErrors($errors);
        }

        return view('admin.submissions.diff.compare', [
            'formSubmission1' => $formSubmission1->getPayload(),
            'formSubmission2' => $formSubmission2->getPayload(),
        ]);
    }
}
