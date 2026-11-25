<?php

namespace App\Http\Controllers\Api\SuperAdmin\V1\Models\Discovery;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Services\SuperAdmin\Models\Discovery\ModelLaunchReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DiscoveryLaunchController extends Controller
{
    /**
     * How each model switched on in the last `days` days is doing in its
     * first week.
     */
    public function index(Request $request, ModelLaunchReport $report): JsonResponse
    {
        $validated = $request->validate(['days' => ['sometimes', 'integer', 'between:1,90']]);

        return ApiResponse::success($report->recent((int) ($validated['days'] ?? 30)));
    }
}
