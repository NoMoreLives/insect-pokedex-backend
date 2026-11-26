<?php

namespace App\Services\Identification;

use RuntimeException;

/** The photo itself is the problem, so trying again will not help. */
class UnreadablePhotoException extends RuntimeException {}
