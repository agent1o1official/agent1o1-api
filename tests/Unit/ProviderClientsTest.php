<?php

use Agent1o1\Inference\InferenceServiceProvider;
use Agent1o1\Toolbox\Http\Safety\GuardedHttp;
use Agent1o1\Toolbox\Integrations\YouTube\YouTubeUploadClient;
use App\Services\SuperAdmin\System\Checks\ReverbCheck;
use Illuminate\Support\Facades\Http;

arch('integrations and services call providers through their API clients')
    ->expect([
        'Agent1o1\Inference',
        'Agent1o1\Toolbox\Integrations',
        'Agent1o1\Toolbox\Credentials',
        'Agent1o1\Toolbox\Documents',
        'Agent1o1\Toolbox\Http\Safety',
        'Agent1o1\Toolbox\Support',
        'Agent1o1\Toolbox\Web',
        'App\Services',
    ])
    ->not->toUse(Http::class)
    ->ignoring([
        GuardedHttp::class,
        InferenceServiceProvider::class,
        ReverbCheck::class,
        YouTubeUploadClient::class,
    ]);
