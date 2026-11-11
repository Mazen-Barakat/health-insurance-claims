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
    | Page sizes for the claims list.
    */
    'pagination' => [
        'default_per_page' => 10,
        'max_per_page' => 100,
    ],

];
