<?php

namespace App\Http\Controllers\Admin;

use App\Contracts\WebSearchable;
use App\Enums\WebSearchFrequency;
use App\Enums\WebSearchIntent;
use App\Http\Controllers\Controller;
use App\Jobs\SearchWebForPetJob;
use App\Models\Pet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Enum;

class WebSearchController extends Controller
{
    public function toggle(Request $request, Pet $pet, string $intent): RedirectResponse|JsonResponse
    {
        [$post, $webSearchIntent] = $this->resolve($pet, $intent);

        if (! $post instanceof WebSearchable) {
            return $this->fail($request, 'Esta mascota no admite esta búsqueda web.');
        }

        $schedule = $post->scheduleFor($webSearchIntent);
        $enabled = ! $schedule->enabled;
        $schedule->forceFill(['enabled' => $enabled])->save();

        activity()
            ->causedBy($request->user())
            ->performedOn($pet)
            ->withProperties(['type' => 'info'])
            ->log(($enabled ? 'activó' : 'desactivó').' la búsqueda web: '.$webSearchIntent->shortLabel());

        $message = $enabled
            ? 'Búsqueda web activada: '.$webSearchIntent->shortLabel().'.'
            : 'Búsqueda web desactivada: '.$webSearchIntent->shortLabel().'.';

        return $this->ok($request, $message, ['enabled' => $enabled]);
    }

    public function trigger(Request $request, Pet $pet, string $intent): RedirectResponse|JsonResponse
    {
        [$post, $webSearchIntent] = $this->resolve($pet, $intent);

        if (! $post instanceof WebSearchable) {
            return $this->fail($request, 'Esta mascota no admite esta búsqueda web.');
        }

        SearchWebForPetJob::dispatch($post, $webSearchIntent, 'manual', $request->user()?->id)->onQueue('web-search');

        activity()
            ->causedBy($request->user())
            ->performedOn($pet)
            ->withProperties(['type' => 'info'])
            ->log('forzó una búsqueda web: '.$webSearchIntent->shortLabel());

        return $this->ok($request, 'Búsqueda web encolada ('.$webSearchIntent->shortLabel().'). Los resultados aparecerán en unos minutos.');
    }

    public function frequency(Request $request, Pet $pet, string $intent): RedirectResponse|JsonResponse
    {
        [$post, $webSearchIntent] = $this->resolve($pet, $intent);

        if (! $post instanceof WebSearchable) {
            return $this->fail($request, 'Esta mascota no admite esta búsqueda web.');
        }

        $validated = $request->validate([
            'web_search_frequency' => ['required', new Enum(WebSearchFrequency::class)],
        ]);

        $frequency = WebSearchFrequency::from($validated['web_search_frequency']);
        $post->scheduleFor($webSearchIntent)->forceFill(['frequency' => $frequency])->save();

        activity()
            ->causedBy($request->user())
            ->performedOn($pet)
            ->withProperties(['type' => 'info'])
            ->log('cambió la frecuencia de búsqueda web ('.$webSearchIntent->shortLabel().') a '.$frequency->label());

        return $this->ok($request, 'Frecuencia de búsqueda web actualizada: '.$frequency->label().'.', [
            'frequency' => $frequency->value,
            'frequency_label' => $frequency->label(),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function ok(Request $request, string $message, array $data = []): RedirectResponse|JsonResponse
    {
        if ($request->wantsJson()) {
            return response()->json(['message' => $message] + $data);
        }

        return redirect()->back()->with('success', $message);
    }

    private function fail(Request $request, string $message): RedirectResponse|JsonResponse
    {
        if ($request->wantsJson()) {
            return response()->json(['message' => $message], 422);
        }

        return redirect()->back()->withErrors(['error' => $message]);
    }

    /**
     * @return array{0: ?WebSearchable, 1: WebSearchIntent}
     */
    private function resolve(Pet $pet, string $intent): array
    {
        $webSearchIntent = WebSearchIntent::tryFrom($intent);
        $post = $pet->getPostModel();

        if (! $webSearchIntent instanceof WebSearchIntent
            || ! $post instanceof WebSearchable
            || ! in_array($webSearchIntent, $post->webSearchIntents(), true)) {
            return [null, $webSearchIntent ?? WebSearchIntent::Origin];
        }

        return [$post, $webSearchIntent];
    }
}
