<?php

return [

    /*
     * Route names excluded from the manifest that `@routes` prints into every
     * layout and that `ziggy:generate` writes to resources/js/ziggy.js.
     *
     * These are development tooling and vendor endpoints that no front-end
     * code calls by name. Shipping them to the browser only enumerates the
     * admin surface for anonymous visitors.
     */
    'except' => [
        'debugbar.*',
        'ignition.*',
        'boost.*',
        'horizon.*',
        'telescope.*',
    ],

];
