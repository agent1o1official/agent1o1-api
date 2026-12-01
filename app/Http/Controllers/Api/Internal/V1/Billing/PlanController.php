<?php

namespace App\Http\Controllers\Api\Internal\V1\Billing;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\Internal\V1\Billing\PlanResource;
use App\Http\Responses\ApiResponse;
use App\Models\Billing\Plan;
use App\Models\Workspaces\Workspace;
use App\Services\Billing\Gateways\GatewayManager;
use Illuminate\Http\Request;

class PlanController extends Controller
{
    /**
     * The public plan catalogue, plus `payments`: which gateways can take a
     * payment right now. With `payments.enabled` false the plans are still
     * listed (so the pricing table renders) but none can be bought.
     */
    public function index(Request $request, Workspace $workspace, GatewayManager $gateways)
    {
        $plans = Plan::query()
            ->where('is_active', true)
            ->where('is_public', true)
            ->whereNull('archived_at')
            ->orderBy('sort_order')
            ->get();

        return ApiResponse::success([
            'plans' => PlanResource::collection($plans),
            'payments' => $gateways->summary(),
        ]);
    }
}
