<?php

namespace App\Services;

use RuntimeException;

/**
 * A draw that the raffle's rules don't allow. The message is shown to the user.
 */
class CannotDrawException extends RuntimeException {}
