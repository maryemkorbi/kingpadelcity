<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * A rule of the club refused the action: a booking already settled, a session
 * that has already begun, a court that still holds bookings. The message is
 * written for the person at the screen, in French, and the controller shows
 * it as it is.
 */
class RuleRefusedException extends RuntimeException
{
}
