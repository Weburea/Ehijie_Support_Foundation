<?php

// Switched-off features. Turn on in .env only after testing.
return [
    'donations' => env('FEATURE_DONATIONS', false),
    'event_registration' => env('FEATURE_EVENT_REGISTRATION', false),
    'testimonials' => env('FEATURE_TESTIMONIALS', false),
    'partners' => env('FEATURE_PARTNERS', false),
];
