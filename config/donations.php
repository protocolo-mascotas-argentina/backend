<?php

return [

    /*
     * Master switch for the donation call to action that rides along every
     * user facing email. Turn it off and the block simply disappears.
     */
    'enabled' => env('DONATIONS_CTA_ENABLED', true),

    /*
     * Where "Invitanos un Cafecito" lands. Kept in config so the platform can
     * change without touching a dozen views.
     */
    'url' => env('DONATIONS_CAFECITO_URL', ''),

];
