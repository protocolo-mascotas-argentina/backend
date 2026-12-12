<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CancelMeetupRequest;
use App\Http\Requests\Admin\StoreMeetupRequest;
use App\Http\Requests\Admin\UpdateMeetupRequest;
use App\Models\Meetup;
use App\Services\Meetups\MeetupNotifier;
use App\Utils\Enums\MeetupAudience;
use App\Utils\Enums\MeetupModality;
use App\Utils\Enums\MeetupStatus;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminMeetupsController extends Controller
{
    public function __construct(private MeetupNotifier $notifier) {}

    public function index(): View
    {
        $meetups = Meetup::query()->withCount('attendees')->get();

        return view('admin.meetups.index', [
            'drafts' => $meetups->filter->isDraft()->sortBy('starts_at'),
            'upcoming' => $meetups->reject->isDraft()->reject->hasEnded()->sortBy('starts_at'),
            'past' => $meetups->reject->isDraft()->filter->hasEnded()->sortByDesc('starts_at'),
        ]);
    }

    /**
     * "Duplicar" lands here with ?duplicar={slug}: the form comes prefilled
     * with everything except the date, and nothing is saved until submitted.
     */
    public function create(Request $request): View
    {
        $source = $request->filled('duplicar')
            ? Meetup::query()->where('slug', $request->string('duplicar'))->first()
            : null;

        $meetup = $source
            ? $source->replicate(['slug', 'starts_at', 'ends_at', 'status', 'published_at', 'cancelled_at', 'cancellation_reason', 'created_by'])
            : new Meetup(['duration_minutes' => 90, 'modality' => MeetupModality::Virtual]);

        return view('admin.meetups.create', $this->formData($meetup) + ['source' => $source]);
    }

    public function store(StoreMeetupRequest $request): RedirectResponse
    {
        $meetup = new Meetup($request->meetupAttributes());
        $meetup->created_by = $request->user()->id;
        $meetup->published_at = $meetup->isPublished() ? now() : null;
        $meetup->save();

        $this->syncCover($request, $meetup);

        return redirect()
            ->route('admin.meetups.index')
            ->with('success', $meetup->isPublished() ? 'Charla publicada.' : 'Charla guardada como borrador.');
    }

    public function edit(Meetup $meetup): View
    {
        $meetup->loadCount('attendees');

        return view('admin.meetups.edit', $this->formData($meetup));
    }

    public function update(UpdateMeetupRequest $request, Meetup $meetup): RedirectResponse
    {
        $wasPublished = $meetup->isPublished();
        $attributes = $request->meetupAttributes();

        if ($meetup->isCancelled()) {
            unset($attributes['status']);
        }

        $meetup->fill($attributes);

        if (! $wasPublished && $meetup->isPublished()) {
            $meetup->published_at = now();
        }

        $changedLogistics = $wasPublished
            ? array_values(array_intersect(Meetup::LOGISTICS_FIELDS, array_keys($meetup->getDirty())))
            : [];

        $meetup->save();

        $this->syncCover($request, $meetup);
        $this->notifier->logisticsChanged($meetup, $changedLogistics);

        $redirect = redirect()->route('admin.meetups.edit', $meetup)->with('success', $changedLogistics === []
            ? 'Charla actualizada.'
            : 'Charla actualizada. Avisamos los cambios por email a las personas anotadas.');

        if ($meetup->capacity !== null && $meetup->attendeeCount() > $meetup->capacity) {
            $redirect->with('warning', "Hay {$meetup->attendeeCount()} personas anotadas y el cupo es de {$meetup->capacity}. Nadie fue dado de baja, pero no se aceptan nuevas inscripciones.");
        }

        return $redirect;
    }

    public function cancel(CancelMeetupRequest $request, Meetup $meetup): RedirectResponse
    {
        if (! $meetup->isPublished()) {
            return back()->with('error', 'Sólo se puede cancelar una charla publicada.');
        }

        $meetup->update([
            'status' => MeetupStatus::Cancelled,
            'cancelled_at' => now(),
            'cancellation_reason' => $request->validated('cancellation_reason'),
        ]);

        $this->notifier->cancelled($meetup);

        return redirect()
            ->route('admin.meetups.index')
            ->with('success', 'Charla cancelada. Avisamos por email a las personas anotadas.');
    }

    public function destroy(Meetup $meetup): RedirectResponse
    {
        if (! $meetup->canBeDeleted()) {
            return back()->with('error', 'La charla tiene personas anotadas: cancelala en lugar de eliminarla.');
        }

        $meetup->delete();

        return redirect()
            ->route('admin.meetups.index')
            ->with('success', 'Charla eliminada.');
    }

    public function attendees(Meetup $meetup): View
    {
        return view('admin.meetups.attendees', [
            'meetup' => $meetup,
            'registrations' => $meetup->registrations()->with('user')->oldest()->get(),
        ]);
    }

    public function exportAttendees(Meetup $meetup): StreamedResponse
    {
        $registrations = $meetup->registrations()->with('user')->oldest()->get();

        return response()->streamDownload(function () use ($registrations): void {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['Nombre', 'Email', 'Anotado el']);

            foreach ($registrations as $registration) {
                fputcsv($output, [$registration->user->name, $registration->user->email, $registration->created_at->format('Y-m-d H:i')]);
            }

            fclose($output);
        }, 'charla-'.$meetup->slug.'-anotados.csv', ['Content-Type' => 'text/csv; charset=utf-8']);
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Meetup $meetup): array
    {
        return [
            'meetup' => $meetup,
            'modalities' => MeetupModality::cases(),
            'audiences' => MeetupAudience::cases(),
            'statuses' => [MeetupStatus::Draft, MeetupStatus::Published],
            'provinces' => array_keys(config('biz.geo.states')),
            'durations' => [30, 60, 90, 120],
        ];
    }

    private function syncCover(StoreMeetupRequest $request, Meetup $meetup): void
    {
        if ($request->hasFile('cover')) {
            $meetup->addMediaFromRequest('cover')->toMediaCollection('cover');

            return;
        }

        if ($request->boolean('remove_cover')) {
            $meetup->clearMediaCollection('cover');
        }
    }
}
