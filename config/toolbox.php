<?php

use Agent1o1\Toolbox\Nodes\Options\OptionsSource;
use Agent1o1\Toolbox\Triggers\Contracts\ProviderIngress;
use Agent1o1\Toolbox\Triggers\Contracts\PushTriggerSource;

return [

    /*
    |--------------------------------------------------------------------------
    | Nodes
    |--------------------------------------------------------------------------
    |
    | paths: folders scanned for classes marked #[Node], keyed by the
    | namespace that maps onto each folder.
    |
    | implementations: interfaces whose concrete classes are discovered and
    | cached with the nodes, each with the folders to scan (namespace =>
    | folder). Read them with `NodeManifest::implementations()`.
    |
    | cache_path: written by `php artisan nodes:cache` (and `php artisan
    | optimize`). When it exists, nodes are read from it instead of scanning
    | the folders.
    |
    | lock_path: every released node type with a hash of how it is described.
    | Written by `php artisan nodes:lock` and checked by `php artisan
    | nodes:check`.
    |
    */

    'nodes' => [
        'paths' => [
            'App\\Nodes' => app_path('Nodes'),
        ],
        'implementations' => [
            OptionsSource::class => [
                'App\\Services\\Workflows\\NodeOptions\\Sources' => app_path('Services/Workflows/NodeOptions/Sources'),
            ],
            PushTriggerSource::class => [
                'App\\Services\\Triggers\\Push' => app_path('Services/Triggers/Push'),
            ],
            ProviderIngress::class => [
                'App\\Services\\Triggers\\Push' => app_path('Services/Triggers/Push'),
            ],
        ],
        'cache_path' => base_path('bootstrap/cache/nodes.php'),
        'lock_path' => base_path('nodes.lock'),
    ],

];
