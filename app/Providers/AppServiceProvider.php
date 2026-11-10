<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // The interface is Bootstrap 5, so the paginator must be too.
        Paginator::useBootstrapFive();

        // Dates are shown to a French-speaking club.
        Carbon::setLocale('fr');
    }
}
