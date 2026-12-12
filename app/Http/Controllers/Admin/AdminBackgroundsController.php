<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Background;
use Illuminate\Http\Request;

class AdminBackgroundsController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('system');

        $backgrounds = Background::all();

        $backgroundsCount = $backgrounds->count();

        return view('admin.backgrounds.index', [
            'backgrounds' => $backgrounds,
            'backgroundsCount' => $backgroundsCount,
        ]);
    }

    public function edit(Background $background)
    {
        $this->authorize('system');

        return view('admin.backgrounds.edit', [
            'background' => $background,
        ]);
    }

    public function update(Background $background, Request $request)
    {
        $this->authorize('system');

        $validated = $request->validate([
            'species' => 'required|string',
            'name' => 'required|string',
            'filename' => 'required|string',
            'keyword' => 'nullable|string',
            'enabled' => 'required|string',
        ]);

        $background->fill($validated);

        $background->save();

        activity()
            ->causedBy(auth()->user())
            ->performedOn($background)
            ->withProperties(['type' => 'info'])
            ->log('editó datos de fondo');

        return response()->json(['status' => 'OK', 'redirect' => route('admin.backgrounds.edit', $background)]);
    }
}
