<?php

namespace App\Services\LocalNetwork;

use RuntimeException;

/**
 * The case cannot seed a network; the message is safe to show to the person.
 */
class NetworkSeedException extends RuntimeException {}
