<?php

namespace App\Services\MatchingShowcase;

use RuntimeException;

/**
 * The lost case cannot illustrate the funnel at all (no location, no public
 * photo, no pet). The message is shown to staff as is.
 */
class ShowcaseNotBuildable extends RuntimeException {}
