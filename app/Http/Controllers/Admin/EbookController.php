<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEbookRequest;
use App\Http\Requests\UpdateEbookRequest;
use App\Models\Ebook;
use App\Utils\Enums\EbookStatus;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;

class EbookController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        $ebooks = Ebook::with('author')
            ->withCount('userProgress')
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('admin.ebooks.index', compact('ebooks'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        $statuses = EbookStatus::cases();

        return view('admin.ebooks.create', compact('statuses'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreEbookRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $validated['author_id'] = auth()->id();

        if (empty($validated['slug'])) {
            $validated['slug'] = Str::slug($validated['title']);
        }

        $ebook = Ebook::create($validated);

        if ($request->hasFile('cover_image')) {
            $ebook->addMediaFromRequest('cover_image')
                ->toMediaCollection('cover');
        }

        activity()
            ->performedOn($ebook)
            ->causedBy(auth()->user())
            ->log('Ebook creado: '.$ebook->title);

        return redirect()
            ->route('admin.ebooks.edit', $ebook)
            ->with('success', 'Ebook creado exitosamente.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Ebook $ebook): View
    {
        $ebook->loadCount('userProgress');
        $statuses = EbookStatus::cases();

        return view('admin.ebooks.edit', compact('ebook', 'statuses'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateEbookRequest $request, Ebook $ebook): RedirectResponse
    {
        $validated = $request->validated();

        if (empty($validated['slug'])) {
            $validated['slug'] = Str::slug($validated['title']);
        }

        $ebook->update($validated);

        if ($request->hasFile('cover_image')) {
            $ebook->clearMediaCollection('cover');
            $ebook->addMediaFromRequest('cover_image')
                ->toMediaCollection('cover');
        }

        activity()
            ->performedOn($ebook)
            ->causedBy(auth()->user())
            ->log('Ebook actualizado: '.$ebook->title);

        return redirect()
            ->route('admin.ebooks.edit', $ebook)
            ->with('success', 'Ebook actualizado exitosamente.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Ebook $ebook): RedirectResponse
    {
        $title = $ebook->title;
        $ebook->delete();

        activity()
            ->causedBy(auth()->user())
            ->log('Ebook eliminado: '.$title);

        return redirect()
            ->route('admin.ebooks.index')
            ->with('success', 'Ebook eliminado exitosamente.');
    }
}
