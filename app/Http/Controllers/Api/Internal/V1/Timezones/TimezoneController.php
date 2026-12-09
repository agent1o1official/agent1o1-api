<?php

namespace App\Http\Controllers\Api\Internal\V1\Timezones;

use Agent1o1\Toolbox\Support\Timezones;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use Illuminate\Http\JsonResponse;

/**
 * The timezone picker's choices: see `Timezones`.
 */
class TimezoneController extends Controller
{
    public function index(): JsonResponse
    {
        return ApiResponse::success([
            'timezones' => Timezones::options(),
        ]);
    }
}
