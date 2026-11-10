<?php

namespace App\Console\Commands;

use App\Services\BookingService;
use Illuminate\Console\Command;

class ExpireHolds extends Command
{
    protected $signature = 'bookings:expire-holds';

    protected $description = 'Release slots whose ten-minute hold has run out';

    public function handle(BookingService $bookings): int
    {
        $released = $bookings->expireStaleHolds();

        $this->info($released.' créneau(x) libéré(s).');

        return self::SUCCESS;
    }
}
