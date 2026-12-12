<?php

namespace App\Services\Meetups;

use RuntimeException;

/**
 * A sign-up or withdrawal the charla no longer accepts. The message is shown
 * to the user as is.
 */
class RsvpRejected extends RuntimeException {}
