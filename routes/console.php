<?php

use Illuminate\Support\Facades\Schedule;

// A hold lasts ten minutes. Checking every minute keeps the grid honest
// without putting any real load on the database.
Schedule::command('bookings:expire-holds')->everyMinute();
