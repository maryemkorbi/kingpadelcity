<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Destination of the club site's booking links
    |--------------------------------------------------------------------------
    | The club's public site has thirty-nine "Réserver" links across fourteen
    | pages (Table 4.5). They all lead to one address: the platform's
    | availability grid. This is the only place that address is set.
    |
    | Left empty, it follows APP_URL. On a server, set BOOKING_URL (or APP_URL)
    | and run `php artisan vitrine:repoint` to write it into the site's pages.
    */
    'booking_url' => env('BOOKING_URL') ?: rtrim((string) env('APP_URL', 'http://localhost:8000'), '/').'/disponibilites',

    /* The working copy of the club's public site. */
    'vitrine_path' => base_path('site-vitrine'),

    /* The rented system the links used to lead to. */
    'previous_booking_host' => 'padel.kingpadelcity.com',

];
