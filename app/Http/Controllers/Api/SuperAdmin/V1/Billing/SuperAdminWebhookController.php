<?php

namespace App\Http\Controllers\Api\SuperAdmin\V1\Billing;

use App\Enums\Billing\PaymentGateway;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\SuperAdmin\V1\ReasonRequest;
use App\Http\Responses\ApiResponse;
use App\Models\Billing\WebhookFailure;
use App\Services\SuperAdmin\Billing\SuperAdminWebhookService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class SuperAdminWebhookController extends Controller
{
    public function __construct(private readonly SuperAdminWebhookService $webhooks) {}

    /**
     * Gateway events our handler failed on, open ones first. Filter with
     * `status` (`open`, `resolved`) and `gateway` (`stripe`, `razorpay`).
     */
    public function failures(Request $request)
    {
        $request->validate([
            'status' => ['nullable', Rule::in(['open', 'resolved'])],
            'gateway' => ['nullable', new Enum(PaymentGateway::class)],
        ]);

        $failures = WebhookFailure::query()
            ->when($request->filled('gateway'), fn ($query) => $query->where('gateway', $request->string('gateway')->toString()))
            ->when($request->string('status')->toString() === 'open', fn ($query) => $query->unresolved())
            ->when($request->string('status')->toString() === 'resolved', fn ($query) => $query->whereNotNull('resolved_at'))
            ->orderByRaw('resolved_at is null desc')
            ->orderByDesc('last_failed_at')
            ->orderByDesc('id')
            ->limit(min($request->integer('limit', 50), 200))
            ->get();

        return ApiResponse::success($failures->map(fn (WebhookFailure $failure): array => [
            'id' => $failure->id,
            'gateway' => $failure->gateway->value,
            'event_id' => $failure->event_id,
            'type' => $failure->type,
            'error' => $failure->error,
            'attempts' => $failure->attempts,
            'first_failed_at' => $failure->first_failed_at,
            'last_failed_at' => $failure->last_failed_at,
            'resolved_at' => $failure->resolved_at,
        ])->all());
    }

    /**
     * `gateway` defaults to Stripe, where every replay began.
     */
    public function replay(ReasonRequest $request, string $eventId)
    {
        $request->validate(['gateway' => ['nullable', new Enum(PaymentGateway::class)]]);

        $gateway = PaymentGateway::tryFrom($request->string('gateway')->toString()) ?? PaymentGateway::Stripe;

        $result = $this->webhooks->replay($request->user('super-admin'), $gateway, $eventId, $request->validated('reason'));

        return ApiResponse::success($result, 'Event replayed.');
    }
}
