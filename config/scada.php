<?php

return [
    // true = the SCADA page shows the built-in simulated feed (for demos). false = real data pushed by WinCC.
    'demo' => (bool) env('SCADA_DEMO', false),

    // A tank reading older than this is shown as "Stale".
    'stale_minutes' => (int) env('SCADA_STALE_MINUTES', 10),

    // If nothing was received for this long, the connection shows as "Disconnected".
    'connection_timeout_seconds' => (int) env('SCADA_CONNECTION_TIMEOUT', 120),

    // How often the SCADA page asks this website for fresh data.
    'poll_seconds' => (int) env('SCADA_POLL_SECONDS', 15),

    // Timezone assumed when a timestamp has no offset. Always ask the SCADA side to include the offset.
    'timezone' => env('SCADA_TIMEZONE', 'Asia/Manila'),

    // Reject plain-HTTP calls to the API. On by default in production.
    'require_https' => (bool) env('SCADA_REQUIRE_HTTPS', env('APP_ENV') === 'production'),

    'max_readings_per_request' => 100,
    'max_future_seconds' => 300,      // timestamps further ahead than this are rejected (wrong PC clock)
    'history_interval_seconds' => 60, // store one history point per tank per minute
    'history_keep_days' => 90,

    
];
