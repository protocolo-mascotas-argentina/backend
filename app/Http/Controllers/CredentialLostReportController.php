<?php

namespace App\Http\Controllers;

use App\Models\PetCredential;
use App\Services\Credential\CredentialPrefillService;
use App\Utils\Enums\Species;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * The reason an IDM earns its price: if the pet ever goes missing, the lost
 * form opens already filled with the data the document certifies.
 */
class CredentialLostReportController extends Controller
{
    public function create(string $petCredential, Request $request, CredentialPrefillService $prefill): RedirectResponse
    {
        $credential = PetCredential::query()->where('token', $petCredential)->firstOrFail();

        abort_unless(
            $credential->isOwnedBy($request->user()) || $request->user()?->can('manage posts'),
            403
        );

        $pet = $credential->petable;

        abort_if($pet === null, 404);

        $request->session()->flashInput($prefill->forLostForm($pet));

        return redirect()->route(
            $credential->species === Species::CAT->value ? 'lost-cats.create' : 'lost-dogs.create'
        )->with('info', 'Cargamos los datos de '.$credential->pet_name.' desde su IDM. Revisalos y completá dónde se perdió.');
    }
}
