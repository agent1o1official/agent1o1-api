<?php

namespace App\Http\Controllers\Api\SuperAdmin\V1\System;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Services\SuperAdmin\System\ChannelHealth;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ChannelHealthController extends Controller
{
    public function __invoke(Request $request, ChannelHealth $health): JsonResponse
    {
        $window = max(1, min($request->integer('hours', 24), 24 * 30));

        return ApiResponse::success($health->report($window));
    }
}
