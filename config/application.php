<?php

/*
| The sign-up form (/anmeldung). Entries are validated here and forwarded by
| a queued job to liegenschaften.aporta-stiftung.ch, which stores them.
*/

return [

    // Closed: the page says so and the endpoint refuses sign-ups.
    'open' => (bool) env('APPLICATION_FORM_OPEN', false),

    // The estate the sign-ups are for (liegenschaften's estates.domain).
    'estate' => env('APPLICATION_ESTATE', 'kornhaus-roetelstrasse'),

    'intake_url' => env('APPLICATION_INTAKE_URL', 'https://liegenschaften.aporta-stiftung.ch/api/v1/applications'),

    'lookups_url' => env('APPLICATION_LOOKUPS_URL', 'https://liegenschaften.aporta-stiftung.ch/api/v1/lookups'),

    // Bearer key for the intake; liegenschaften's admin .env has its hash.
    'intake_api_key' => env('INTAKE_API_KEY'),

    // Who hears about a sign-up that could not be forwarded.
    'failure_alert_email' => env('APPLICATION_FAILURE_ALERT_EMAIL'),

];
