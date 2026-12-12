<?php

namespace App\Traits;

use Illuminate\Http\Request;

/**
 * The staged photo uploader only accepts an event id this browser session was
 * actually handed, which is what stops a stranger from writing into someone
 * else's upload folder. Every form that renders the uploader has to register
 * its event id here, or the first photo comes back 403.
 */
trait RemembersFormEventIds
{
    /**
     * Keep the last handful, so a family with a couple of tabs open does not
     * lose the uploader on the older one.
     */
    protected function rememberEventId(Request $request, string $eventId): void
    {
        $ids = (array) $request->session()->get('form_event_ids', []);
        $ids[] = $eventId;
        $ids = array_values(array_unique(array_slice($ids, -10)));

        $request->session()->put('form_event_ids', $ids);
    }
}
