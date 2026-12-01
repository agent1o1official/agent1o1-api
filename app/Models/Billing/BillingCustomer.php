<?php

namespace App\Models\Billing;

use App\Enums\Billing\PaymentGateway;
use App\Models\Workspaces\Workspace;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A workspace's customer record at one payment gateway. The workspace is the
 * paying party everywhere in this app; this row is how a gateway's customer
 * id is traced back to it.
 *
 * @property PaymentGateway $gateway
 */
#[Fillable(['workspace_id', 'gateway', 'gateway_customer_id'])]
class BillingCustomer extends Model
{
    use HasUuids;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'gateway' => PaymentGateway::class,
        ];
    }

    /**
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    public static function findWorkspace(PaymentGateway $gateway, string $gatewayCustomerId): ?Workspace
    {
        return self::query()
            ->where('gateway', $gateway)
            ->where('gateway_customer_id', $gatewayCustomerId)
            ->first()
            ?->workspace;
    }
}
