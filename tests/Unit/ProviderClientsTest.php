<?php

use Illuminate\Support\Facades\Http;

arch('integrations, dropdowns, push triggers and channels call providers through their API clients')
    ->expect([
        'App\Nodes\Integrations',
        'App\Services\Workflows\NodeOptions\Sources',
        'App\Services\Triggers\Push',
        'App\Services\Channels',
    ])
    ->not->toUse(Http::class);
