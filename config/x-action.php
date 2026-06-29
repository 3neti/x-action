<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Strict Resolution
    |--------------------------------------------------------------------------
    |
    | When disabled, invalid action providers are ignored during resolution.
    | When enabled, invalid action providers raise an exception before any
    | action data is returned to the caller.
    |
    */
    'strict' => false,

    /*
    |--------------------------------------------------------------------------
    | Action Registry
    |--------------------------------------------------------------------------
    |
    | Host applications may map workflow events or states to action provider
    | class strings. Runtime registration through the registry is also
    | supported and preserves registration order.
    |
    */
    'registry' => [
        'actions' => [
            // 'claim.succeeded' => [
            //     App\Actions\OpenClaimRiderAction::class,
            // ],
        ],
    ],
];
