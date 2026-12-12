<?php

namespace App\Http\Controllers\Admin;

use App\Actions\RenamePet;
use App\Http\Controllers\Controller;
use App\Models\Pet;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RenamePetController extends Controller
{
    public function __construct(private RenamePet $renamePet)
    {
        //
    }

    public function show(Pet $pet): View
    {
        $this->authorize('manage posts');

        return view('admin.pets.rename', [
            'pet' => $pet,
            'thumbnailUrl' => $pet->getPostModel()?->getThumbnailURL(),
        ]);
    }

    public function rename(Pet $pet, Request $request): RedirectResponse
    {
        $this->authorize('manage posts');

        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                function (string $attribute, mixed $value, Closure $fail) use ($pet): void {
                    if (trim((string) $value) === (string) $pet->name) {
                        $fail('El nuevo nombre debe ser distinto al actual.');
                    }
                },
            ],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $this->renamePet->execute($pet, $validated['name'], $validated['reason']);

        return redirect()
            ->route('admin.pets.edit', $pet)
            ->with('status', "Mascota renombrada a '{$pet->name}'.");
    }
}
