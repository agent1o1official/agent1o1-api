<?php

namespace App\Http\Controllers\Api\SuperAdmin\V1\Customers;

use App\Enums\Auth\AuthEvent;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\Auth\AuthEventLog;
use App\Models\User;
use App\Services\SuperAdmin\Audit\SuperAdminAuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/**
 * A customer's sign-in history: the account's own security log
 * (`auth_events`), the same rows the customer sees under Settings →
 * Security, newest first, with a 30-day summary for fraud and
 * "was this me?" cases. Reading it is audited.
 */
class CustomerSignInController extends Controller
{
    /** The events that count as a failed attempt in the summary. */
    private const array FAILURES = [AuthEvent::LoginFailed, AuthEvent::AccountLocked, AuthEvent::TwoFactorChallengeFailed];

    public function __construct(private readonly SuperAdminAuditLogger $audit) {}

    public function __invoke(Request $request, User $user): JsonResponse
    {
        $request->validate([
            'events' => ['nullable', 'array'],
            'events.*' => [Rule::enum(AuthEvent::class)],
        ]);

        $events = AuthEventLog::query()
            ->where('user_id', $user->id)
            ->when($request->filled('events'), fn ($query) => $query->whereIn('event', (array) $request->input('events')))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($this->perPage($request));

        $this->audit->record($request->user('super-admin'), 'users.sign_ins_viewed', $user);

        return ApiResponse::success([
            'events' => collect($events->items())->map(fn (AuthEventLog $event): array => [
                'id' => $event->id,
                'event' => $event->event->value,
                'label' => $event->event->label(),
                'failed' => in_array($event->event, self::FAILURES, true),
                'ip_address' => $event->ip_address,
                'user_agent' => $event->user_agent,
                'new_device' => (bool) ($event->context['new_device'] ?? false),
                'created_at' => $event->created_at?->toIso8601String(),
            ])->all(),
            'summary' => $this->summary($user),
            'event_types' => collect(AuthEvent::cases())->map(fn (AuthEvent $event): array => ['value' => $event->value, 'label' => $event->label()])->all(),
            'meta' => ['current_page' => $events->currentPage(), 'last_page' => $events->lastPage(), 'per_page' => $events->perPage(), 'total' => $events->total()],
        ]);
    }

    /**
     * @return array{sign_ins_30d: int, failed_30d: int, ip_addresses_30d: int, new_devices_30d: int, last_signed_in_at: ?string}
     */
    private function summary(User $user): array
    {
        $recent = AuthEventLog::query()->where('user_id', $user->id)->where('created_at', '>=', now()->subDays(30));
        $signIns = (clone $recent)->where('event', AuthEvent::LoggedIn);

        $lastSignIn = AuthEventLog::query()->where('user_id', $user->id)->where('event', AuthEvent::LoggedIn)->latest('created_at')->value('created_at');

        return [
            'sign_ins_30d' => (clone $signIns)->count(),
            'failed_30d' => (clone $recent)->whereIn('event', self::FAILURES)->count(),
            'ip_addresses_30d' => (clone $recent)->whereNotNull('ip_address')->distinct()->count('ip_address'),
            'new_devices_30d' => (clone $signIns)->get(['context'])->filter(fn (AuthEventLog $event): bool => (bool) ($event->context['new_device'] ?? false))->count(),
            'last_signed_in_at' => $lastSignIn === null ? null : Carbon::parse($lastSignIn)->toIso8601String(),
        ];
    }
}
