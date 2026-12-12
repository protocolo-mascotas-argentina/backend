<?php

namespace App\Http\Controllers;

use App\Actions\CorrectQuickPostPhone;
use App\Http\Requests\CorrectQuickPostPhoneRequest;
use App\Utils\Phone\ArgentinePhone;
use Illuminate\Http\RedirectResponse;

/**
 * Fixes the phone of a quick post from the success or completion page,
 * where it is read back after publishing.
 */
class QuickPostPhoneController extends Controller
{
    public function update(CorrectQuickPostPhoneRequest $request, CorrectQuickPostPhone $correct): RedirectResponse
    {
        $correct->handle($request->user(), $request->submission(), $request->phone());

        return back()->with('phone_corrected', ArgentinePhone::display($request->phone()) ?? $request->phone());
    }
}
