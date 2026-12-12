<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\FrequentlyAskedQuestion;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class FaqController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): View
    {
        $this->authorize('system');

        $faqs = FrequentlyAskedQuestion::query()->orderBy('position')->get();

        return view('admin.faqs.index', [
            'faqs' => $faqs,
            'stats' => [
                'total' => $faqs->count(),
                'visible' => $faqs->where('display_front', true)->count(),
                'hidden' => $faqs->where('display_front', false)->count(),
            ],
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        $this->authorize('system');

        return view('admin.faqs.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $this->authorize('system');

        $validated = $request->validate([
            'question' => 'required|string|max:255',
            'answer' => 'required|string',
            'position' => 'nullable|integer|min:1',
            'display_front' => 'boolean',
        ]);

        // An unchecked box sends nothing, so the flag is read from the request
        // rather than from the validated payload.
        $validated['display_front'] = $request->boolean('display_front');

        // Get the highest position and add 1 if position not provided
        if (! isset($validated['position'])) {
            $validated['position'] = FrequentlyAskedQuestion::max('position') + 1;
        }

        $faq = FrequentlyAskedQuestion::create($validated);

        Cache::forget('site.faqs');

        activity()
            ->causedBy(auth()->user())
            ->performedOn($faq)
            ->withProperties(['type' => 'success'])
            ->log('creó una pregunta frecuente');

        return redirect()
            ->route('admin.faqs.index')
            ->with('success', 'Pregunta frecuente creada exitosamente.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(FrequentlyAskedQuestion $faq): View
    {
        $this->authorize('system');

        return view('admin.faqs.edit', compact('faq'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, FrequentlyAskedQuestion $faq): RedirectResponse
    {
        $this->authorize('system');

        $validated = $request->validate([
            'question' => 'required|string|max:255',
            'answer' => 'required|string',
            'position' => 'required|integer|min:1',
            'display_front' => 'boolean',
        ]);

        $validated['display_front'] = $request->boolean('display_front');

        $faq->update($validated);

        Cache::forget('site.faqs');

        activity()
            ->causedBy(auth()->user())
            ->performedOn($faq)
            ->withProperties(['type' => 'info'])
            ->log('actualizó una pregunta frecuente');

        return redirect()
            ->route('admin.faqs.index')
            ->with('success', 'Pregunta frecuente actualizada exitosamente.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(FrequentlyAskedQuestion $faq): RedirectResponse
    {
        $this->authorize('system');

        activity()
            ->causedBy(auth()->user())
            ->performedOn($faq)
            ->withProperties(['type' => 'danger'])
            ->log('eliminó una pregunta frecuente');

        $faq->delete();

        Cache::forget('site.faqs');

        return redirect()
            ->route('admin.faqs.index')
            ->with('success', 'Pregunta frecuente eliminada exitosamente.');
    }

    /**
     * Update FAQ positions via AJAX.
     */
    public function reorder(Request $request): RedirectResponse
    {
        $this->authorize('system');

        $validated = $request->validate([
            'faqs' => 'required|array',
            'faqs.*.id' => 'required|exists:frequently_asked_questions,id',
            'faqs.*.position' => 'required|integer|min:1',
        ]);

        foreach ($validated['faqs'] as $faqData) {
            FrequentlyAskedQuestion::where('id', $faqData['id'])
                ->update(['position' => $faqData['position']]);
        }

        Cache::forget('site.faqs');

        activity()
            ->causedBy(auth()->user())
            ->withProperties(['type' => 'info'])
            ->log('reordenó las preguntas frecuentes');

        return redirect()
            ->route('admin.faqs.index')
            ->with('success', 'Orden actualizado exitosamente.');
    }
}
