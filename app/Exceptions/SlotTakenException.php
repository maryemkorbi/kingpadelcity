<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Raised when PostgreSQL refuses a booking because the slot was taken between
 * the moment the client saw it free and the moment they submitted.
 *
 * This is not an error in the code. It is the exclusion constraint doing its
 * job: the loser of a race is told the truth instead of being sold a court
 * that somebody else already has.
 */
class SlotTakenException extends RuntimeException
{
}
