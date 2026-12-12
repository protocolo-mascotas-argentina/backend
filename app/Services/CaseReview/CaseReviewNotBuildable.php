<?php

namespace App\Services\CaseReview;

use RuntimeException;

/**
 * The lost case lacks what a review needs (a pet, a geolocated place). The
 * message is shown to whoever asked for the run.
 */
class CaseReviewNotBuildable extends RuntimeException {}
