<?php

/*
|--------------------------------------------------------------------------
| Claims Business Settings
|--------------------------------------------------------------------------
|
| Settings specific to the insurance domain, kept apart from framework
| configuration so business assumptions are easy to find and change.
|
*/

return [

    /*
    | Timezone in which the operations team works. It decides what "today"
    | means when checking that a treatment date is not in the future.
    | Timestamps are still stored and returned in UTC.
    */
    'timezone' => env('CLAIMS_TIMEZONE', 'Africa/Cairo'),

    /*
    | ISO 4217 code of the single currency used for limits and claims.
    */
    'currency' => env('CLAIMS_CURRENCY', 'EGP'),

    /*
    | Log channel that records every review decision (see config/logging.php).
    */
    'decision_log_channel' => env('DECISION_LOG_CHANNEL', 'decisions'),

    /*
    | Page sizes for the claims list.
    */
    /*
    | Requests allowed per minute for each client IP address. Reads cover
    | every GET; writes cover submitting, approving and rejecting claims.
    | Generous on purpose: they stop runaway scripts and floods, not people.
    */
    'rate_limits' => [
        'reads' => (int) env('RATE_LIMIT_READS_PER_MINUTE', 300),
        'writes' => (int) env('RATE_LIMIT_WRITES_PER_MINUTE', 60),
    ],

    'pagination' => [
        'default_per_page' => 10,
        'max_per_page' => 100,
    ],

];
