<?php

namespace App\Services\Meetups;

use App\Models\Meetup;
use Illuminate\Support\Carbon;

/**
 * "Add to calendar" for people who signed up: a Google Calendar link and an
 * .ics file, which covers Apple Calendar and Outlook.
 */
class MeetupCalendar
{
    public function googleUrl(Meetup $meetup): string
    {
        return 'https://calendar.google.com/calendar/render?'.http_build_query([
            'action' => 'TEMPLATE',
            'text' => $meetup->title,
            'dates' => $this->utc($meetup->starts_at).'/'.$this->utc($meetup->ends_at),
            'details' => $this->details($meetup),
            'location' => $this->location($meetup),
        ], '', '&', PHP_QUERY_RFC3986);
    }

    public function ics(Meetup $meetup): string
    {
        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Mision Mascota//Charlas//ES',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            'UID:charla-'.$meetup->id.'@'.parse_url(config('app.url'), PHP_URL_HOST),
            'DTSTAMP:'.$this->utc(now()),
            'DTSTART:'.$this->utc($meetup->starts_at),
            'DTEND:'.$this->utc($meetup->ends_at),
            'SUMMARY:'.$this->escape($meetup->title),
            'DESCRIPTION:'.$this->escape($this->details($meetup)),
            'LOCATION:'.$this->escape($this->location($meetup)),
            'URL:'.route('meetups.show', $meetup),
            'STATUS:'.($meetup->isCancelled() ? 'CANCELLED' : 'CONFIRMED'),
            'END:VEVENT',
            'END:VCALENDAR',
        ];

        return implode("\r\n", $lines)."\r\n";
    }

    public function filename(Meetup $meetup): string
    {
        return 'charla-'.$meetup->slug.'.ics';
    }

    private function details(Meetup $meetup): string
    {
        return collect([
            $meetup->summary,
            'Grupo de WhatsApp: '.$meetup->whatsapp_url,
            $meetup->virtual_url ? 'Link de la llamada: '.$meetup->virtual_url : null,
            'Más información: '.route('meetups.show', $meetup),
        ])->filter()->implode("\n\n");
    }

    private function location(Meetup $meetup): string
    {
        if (! $meetup->modality->hasVenue()) {
            return $meetup->virtual_url ?? 'Virtual';
        }

        return collect([$meetup->venue_name, $meetup->address, $meetup->city, $meetup->province])
            ->filter()
            ->implode(', ');
    }

    private function utc(Carbon $date): string
    {
        return $date->copy()->utc()->format('Ymd\THis\Z');
    }

    private function escape(string $text): string
    {
        return str_replace(['\\', ';', ',', "\r\n", "\n"], ['\\\\', '\;', '\\,', '\\n', '\\n'], $text);
    }
}
