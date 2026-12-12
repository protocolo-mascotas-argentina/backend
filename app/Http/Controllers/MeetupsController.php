<?php

namespace App\Http\Controllers;

use App\Models\Meetup;
use App\Services\Community\FacePile;
use App\Services\Meetups\MeetupCalendar;
use App\Services\Meetups\MeetupRsvp;
use App\Services\Meetups\RsvpRejected;
use App\Utils\Enums\MeetupAudience;
use App\Utils\Enums\MeetupStatus;
use App\Utils\SEO\SEOManager;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class MeetupsController extends Controller
{
    private const PAST_LIMIT = 6;

    public function __construct(
        private SEOManager $seoManager,
        private FacePile $facePile,
    ) {}

    public function index(Request $request): View
    {
        $audience = MeetupAudience::tryFrom((string) $request->query('publico'));

        $viewer = $request->user();
        $faces = $viewer === null ? [] : FacePile::attendeesEagerLoad();

        $upcoming = Meetup::query()
            ->listed()
            ->upcoming()
            ->withCount('attendees')
            ->with($faces)
            ->when($audience, fn (Builder $query) => $query->whereJsonContains('audiences', $audience->value))
            ->orderBy('starts_at')
            ->get();

        $past = Meetup::query()
            ->where('status', MeetupStatus::Published)
            ->past()
            ->withCount('attendees')
            ->with($faces)
            ->latest('starts_at')
            ->limit(self::PAST_LIMIT)
            ->get();

        $attending = $request->user() === null ? collect() : Meetup::query()
            ->where('status', MeetupStatus::Published)
            ->upcoming()
            ->whereHas('attendees', fn (Builder $query) => $query->whereKey($request->user()->id))
            ->orderBy('starts_at')
            ->get();

        $this->seoManager->apply(
            'Charlas - Misión Mascota',
            $upcoming->first(fn (Meetup $meetup): bool => $meetup->coverUrl() !== null)?->coverUrl(),
            'Charlas virtuales y presenciales para rescatistas, tránsitos y personas que quieren ayudar a usar las herramientas de Misión Mascota.'
        );

        return view('meetups.index', [
            'upcoming' => $upcoming,
            'past' => $past,
            'attending' => $attending,
            'facesByMeetup' => $viewer === null ? [] : $upcoming->concat($past)
                ->mapWithKeys(fn (Meetup $meetup): array => [$meetup->id => $this->facePile->attendees($meetup, $viewer)])
                ->all(),
            'audiences' => MeetupAudience::cases(),
            'selectedAudience' => $audience,
        ]);
    }

    public function show(Request $request, Meetup $meetup, MeetupCalendar $calendar): View
    {
        $user = $request->user();

        abort_if($meetup->isDraft() && ! $user?->can('manage', Meetup::class), 404);

        $meetup->loadCount('attendees');

        $this->seoManager->apply(
            $meetup->title.' - Charlas - Misión Mascota',
            $meetup->coverUrl(),
            collect([
                'Charla '.mb_strtolower($meetup->modality->label()),
                $meetup->scheduleLabel(),
                $meetup->placeLabel(),
            ])->filter()->implode(' · ')
        );

        if ($user === null) {
            return view('meetups.teaser', ['meetup' => $meetup]);
        }

        $canSeeLinks = $user->can('viewPrivateLinks', $meetup);

        return view('meetups.show', [
            'meetup' => $meetup,
            'isAttending' => $meetup->hasAttendee($user),
            'attendeeFaces' => $this->facePile->attendees($meetup, $user),
            'canSeeLinks' => $canSeeLinks,
            'googleCalendarUrl' => $canSeeLinks ? $calendar->googleUrl($meetup) : null,
            'hasVerifiedEmail' => $user->hasVerifiedEmail(),
        ]);
    }

    /**
     * Target of the guest teaser's "Ingresá" link: the auth middleware sends
     * guests to the login and brings them back here, then on to the charla.
     */
    public function login(Meetup $meetup): RedirectResponse
    {
        return redirect()->route('meetups.show', $meetup);
    }

    /**
     * "Crear cuenta" and "Verificá tu email" land here. Remembering the charla
     * as the intended URL lets the email verification link bring people back
     * to it, since verifying is what unlocks signing up.
     */
    public function signup(Request $request, Meetup $meetup): RedirectResponse
    {
        abort_if($meetup->isDraft(), 404);

        $user = $request->user();

        if ($user?->hasVerifiedEmail()) {
            return redirect()->route('meetups.show', $meetup);
        }

        redirect()->setIntendedUrl(route('meetups.show', $meetup));

        return redirect()->route($user === null ? 'register' : 'verification.notice');
    }

    public function attend(Request $request, Meetup $meetup, MeetupRsvp $rsvp): RedirectResponse
    {
        abort_if($meetup->isDraft(), 404);

        try {
            $rsvp->attend($meetup, $request->user());
        } catch (RsvpRejected $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('meetups.show', $meetup)
            ->with('success', '¡Listo, te anotaste! Sumate al grupo de WhatsApp para coordinar el resto.');
    }

    public function withdraw(Request $request, Meetup $meetup, MeetupRsvp $rsvp): RedirectResponse
    {
        abort_if($meetup->isDraft(), 404);

        try {
            $rsvp->withdraw($meetup, $request->user());
        } catch (RsvpRejected $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('meetups.show', $meetup)
            ->with('success', 'Te desanotaste de la charla.');
    }

    public function calendar(Request $request, Meetup $meetup, MeetupCalendar $calendar): Response
    {
        abort_unless($request->user()->can('viewPrivateLinks', $meetup), 403);

        return response($calendar->ics($meetup), 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.$calendar->filename($meetup).'"',
        ]);
    }
}
