<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\InstagramScheduleSettingsRequest;
use App\Http\Requests\Admin\PinInstagramPostRequest;
use App\Http\Requests\Admin\PublishInstagramPostRequest;
use App\Http\Requests\Admin\ScheduleInstagramPostsRequest;
use App\Models\InstagramPost;
use App\Services\Instagram\InstagramPetPublishing;
use App\Services\Instagram\InstagramSchedule;
use App\Services\Instagram\InstagramSuggestions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use RuntimeException;

/**
 * The Instagram posting queue on the publishing page: queue several cases
 * at once, reorder them, fix a time, edit, send one now, take one out, and
 * the switches and posting times. Every rule is in {@see InstagramSchedule}.
 */
class InstagramScheduleController extends Controller
{
    public function batch(ScheduleInstagramPostsRequest $request, InstagramSchedule $schedule, InstagramSuggestions $suggestions): RedirectResponse
    {
        $result = $schedule->addMany(
            array_values((array) $request->validated('references')),
            $request->user(),
            array_values((array) $request->validated('force', [])),
        );

        $suggestions->forget();

        $redirect = $this->toQueue()->with('success', count($result['scheduled']) === 1
            ? 'Se programó 1 caso.'
            : 'Se programaron '.count($result['scheduled']).' casos.');

        if ($result['errors'] !== []) {
            $redirect->withErrors(array_map(
                fn (string $reference, string $error): string => "{$reference}: {$error}",
                array_keys($result['errors']),
                $result['errors'],
            ));
        }

        return $redirect;
    }

    public function update(PublishInstagramPostRequest $request, InstagramPost $instagramPost, InstagramPetPublishing $publishing): RedirectResponse
    {
        $handle = (string) $request->validated('instagram_handle');

        try {
            $publishing->reviseScheduled(
                $instagramPost,
                (string) $request->validated('caption'),
                $request->boolean('tag_on_photo') ? $handle : null,
                $request->boolean('invite_collaborator') ? $handle : null,
                $request->photoKeys(),
                $request->scheduledGatheringIds(),
            );
        } catch (RuntimeException $exception) {
            return back()->withInput()->withErrors(['caption' => $exception->getMessage()]);
        }

        return $this->toQueue()->with('success', "Se guardaron los cambios de {$instagramPost->pet->reference()}.");
    }

    public function move(Request $request, InstagramPost $instagramPost, InstagramSchedule $schedule): RedirectResponse
    {
        $this->authorize('system');

        return $this->attempt(fn () => $schedule->move($instagramPost, $request->input('direction') === 'up' ? -1 : 1));
    }

    public function pin(PinInstagramPostRequest $request, InstagramPost $instagramPost, InstagramSchedule $schedule): RedirectResponse
    {
        return $this->attempt(
            fn () => $schedule->pin($instagramPost, Carbon::parse((string) $request->validated('scheduled_at'))),
            "{$instagramPost->pet->reference()} quedó fijado.",
        );
    }

    public function unpin(InstagramPost $instagramPost, InstagramSchedule $schedule): RedirectResponse
    {
        $this->authorize('system');

        return $this->attempt(fn () => $schedule->unpin($instagramPost), "{$instagramPost->pet->reference()} vuelve a seguir la cola.");
    }

    public function now(InstagramPost $instagramPost, InstagramSchedule $schedule): RedirectResponse
    {
        $this->authorize('system');

        return $this->attempt(function () use ($instagramPost, $schedule): void {
            $schedule->fireNow($instagramPost);
        }, "{$instagramPost->pet->reference()} salió hacia Instagram. Actualizá en unos segundos para ver cómo fue.");
    }

    public function retry(InstagramPost $instagramPost, InstagramSchedule $schedule): RedirectResponse
    {
        $this->authorize('system');

        return $this->attempt(function () use ($instagramPost, $schedule): void {
            $schedule->retry($instagramPost);
        }, "{$instagramPost->pet->reference()} volvió a la cola.");
    }

    public function destroy(InstagramPost $instagramPost, InstagramSchedule $schedule, InstagramSuggestions $suggestions): RedirectResponse
    {
        $this->authorize('system');

        $reference = $instagramPost->pet->reference();

        return $this->attempt(function () use ($instagramPost, $schedule, $suggestions): void {
            $schedule->remove($instagramPost);
            $suggestions->forget();
        }, "{$reference} salió de la cola.");
    }

    public function repack(InstagramSchedule $schedule): RedirectResponse
    {
        $this->authorize('system');

        return $this->attempt(fn () => $schedule->repack(), 'La cola se reacomodó en los horarios actuales.');
    }

    public function settings(InstagramScheduleSettingsRequest $request, InstagramSchedule $schedule): RedirectResponse
    {
        $settings = $schedule->settings();
        $wasPaused = $settings->paused;

        $settings->enabled = $request->boolean('enabled');
        $settings->paused = $request->boolean('paused');
        $settings->pauseReason = $settings->paused ? ($wasPaused ? $settings->pauseReason : 'Pausada por el equipo.') : null;
        $settings->slots = $request->slots();
        $settings->dailyCap = (int) $request->validated('daily_cap');
        $settings->minGapMinutes = (int) $request->validated('min_gap_minutes');
        $settings->autoQueueFound = $request->boolean('auto_queue_found');
        $settings->autoQueueLost = $request->boolean('auto_queue_lost');
        $settings->foundDelayMinutes = (int) $request->validated('found_delay_minutes');
        $settings->foundDailyCap = (int) $request->validated('found_daily_cap');
        $settings->save();

        activity()
            ->causedBy($request->user())
            ->withProperties(['enabled' => $settings->enabled, 'paused' => $settings->paused, 'slots' => $settings->slots, 'daily_cap' => $settings->dailyCap, 'min_gap_minutes' => $settings->minGapMinutes, 'auto_queue_found' => $settings->autoQueueFound, 'auto_queue_lost' => $settings->autoQueueLost, 'found_delay_minutes' => $settings->foundDelayMinutes, 'found_daily_cap' => $settings->foundDailyCap])
            ->log('Cambió la cola de Instagram');

        return $this->toQueue()->with('success', 'Se guardó la configuración de la cola.');
    }

    /**
     * @param  callable(): mixed  $action
     */
    private function attempt(callable $action, ?string $success = null): RedirectResponse
    {
        try {
            $action();
        } catch (RuntimeException $exception) {
            return $this->toQueue()->withErrors(['queue' => $exception->getMessage()]);
        }

        $redirect = $this->toQueue();

        return $success === null ? $redirect : $redirect->with('success', $success);
    }

    private function toQueue(): RedirectResponse
    {
        return redirect()->route('admin.instagram.index')->withFragment('programadas');
    }
}
