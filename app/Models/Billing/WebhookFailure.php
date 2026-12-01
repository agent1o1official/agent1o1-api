<?php

namespace App\Models\Billing;

use App\Enums\Billing\PaymentGateway;
use Database\Factories\Billing\WebhookFailureFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * A gateway webhook event our handler failed on (see the migration for why
 * this exists). One row per event: a repeat failure raises `attempts`, and
 * the row is resolved when the event is finally processed, by the gateway's
 * own retry or by a super admin's replay.
 *
 * @property PaymentGateway $gateway
 * @property array<string, mixed>|null $payload
 */
#[Fillable(['gateway', 'event_id', 'type', 'error', 'payload', 'attempts', 'first_failed_at', 'last_failed_at', 'resolved_at'])]
class WebhookFailure extends Model
{
    /** @use HasFactory<WebhookFailureFactory> */
    use HasFactory, HasUuids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'gateway' => PaymentGateway::class,
            'payload' => 'array',
            'attempts' => 'integer',
            'first_failed_at' => 'datetime',
            'last_failed_at' => 'datetime',
            'resolved_at' => 'datetime',
        ];
    }

    /**
     * @param  Builder<WebhookFailure>  $query
     * @return Builder<WebhookFailure>
     */
    public function scopeUnresolved(Builder $query): Builder
    {
        return $query->whereNull('resolved_at');
    }

    /**
     * @param  array<string, mixed>|null  $payload
     */
    public static function record(PaymentGateway $gateway, string $eventId, string $type, string $error, ?array $payload = null): self
    {
        $failure = self::query()->firstOrNew(['gateway' => $gateway, 'event_id' => $eventId]);

        $failure->fill([
            'type' => $type,
            'error' => Str::limit($error, 1000, ''),
            'payload' => $payload ?? $failure->payload,
            'attempts' => $failure->exists ? $failure->attempts + 1 : 1,
            'first_failed_at' => $failure->first_failed_at ?? now(),
            'last_failed_at' => now(),
            'resolved_at' => null,
        ])->save();

        return $failure;
    }

    public static function resolve(PaymentGateway $gateway, string $eventId): void
    {
        self::query()
            ->where('gateway', $gateway)
            ->where('event_id', $eventId)
            ->whereNull('resolved_at')
            ->update(['resolved_at' => now()]);
    }
}
