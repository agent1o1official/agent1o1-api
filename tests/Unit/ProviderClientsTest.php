<?php

use App\Services\Http\GuardedHttp;
use App\Services\SuperAdmin\System\Checks\ReverbCheck;
use Illuminate\Support\Facades\Http;

arch('integrations and services call providers through their API clients')
    ->expect([
        'App\Nodes\Integrations',
        'App\Services',
    ])
    ->not->toUse(Http::class)
    ->ignoring([
        GuardedHttp::class,
        ReverbCheck::class,
    ]);
