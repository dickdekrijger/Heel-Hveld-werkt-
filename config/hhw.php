<?php

return [
    'contact' => [
        'phone' => env('HHW_PHONE', '0184 76 40 64'),
        'phone_href' => env('HHW_PHONE_HREF', '+31184764064'),
        'email' => env('HHW_EMAIL', 'info@heelhardinxveldwerkt.nl'),
        'street' => 'Peulenstraat 240',
        'postal' => '3371 AS Hardinxveld-Giessendam',
        'walk_in' => 'di & do 9–12 uur',
    ],

    // Aanvragen via /meedoen gaan rechtstreeks naar de gemeente.
    'municipality_email' => env('HHW_MUNICIPALITY_EMAIL', env('HHW_EMAIL', 'info@heelhardinxveldwerkt.nl')),

    // Teller "matches sinds de start" begint met dit aantal (historie van het vorige platform).
    'matches_offset' => (int) env('HHW_MATCHES_OFFSET', 0),

    // Social-media boost per vacature per dag, in euro's.
    'boost_rates' => [10, 20, 30],

    'gtm_id' => env('GTM_ID'),
];
