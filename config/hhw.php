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

    // Meta-pixel en Conversions API. Eén pixel voor alle sites; de site gaat mee als parameter.
    // Zonder pixel-ID laadt er niets; zonder token gaan er geen server-events naar Meta.
    'meta' => [
        'pixel_id' => env('META_PIXEL_ID'),
        'capi_token' => env('META_CAPI_TOKEN'),
        'test_event_code' => env('META_TEST_EVENT_CODE'),
        'graph_version' => env('META_GRAPH_VERSION', 'v24.0'),
    ],

    // Naam van de cookie met de cookiekeuze: "all" (alles) of "necessary" (alleen noodzakelijk).
    'consent_cookie' => 'hhw_consent',

    // Domein van de standaardsite (ook gebruikt voor localhost en onbekende domeinen).
    'default_domain' => env('HHW_DEFAULT_DOMAIN', 'heelhardinxveldwerkt.nl'),

    'invoicing' => [
        'vat_rate' => 21,
        'payment_term_days' => 14,
        'seller' => [
            'name' => env('HHW_SELLER_NAME', 'MUSTANG B.V.'),
            'address' => env('HHW_SELLER_ADDRESS', 'Peulenstraat 240, 3371 AS Hardinxveld-Giessendam'),
            'kvk' => env('HHW_SELLER_KVK'),
            'vat_number' => env('HHW_SELLER_VAT'),
            'iban' => env('HHW_SELLER_IBAN'),
            'email' => env('HHW_SELLER_EMAIL', 'facturen@mustang.dev'),
        ],
    ],

    'jortt' => [
        'client_id' => env('JORTT_CLIENT_ID'),
        'client_secret' => env('JORTT_CLIENT_SECRET'),
        // Nieuwe facturen van alle sites komen onder één handelsnaam.
        'tradename' => env('JORTT_TRADENAME'),
        'tradename_id' => env('JORTT_TRADENAME_ID'),
        'base_url' => env('JORTT_BASE_URL', 'https://api.jortt.nl'),
        'token_url' => env('JORTT_TOKEN_URL', 'https://app.jortt.nl/oauth-provider/oauth/token'),
    ],
];
