<?php

namespace App\Models\Billing;

use App\Enums\Billing\CreditPackStatus;
use App\Enums\Billing\PaymentGateway;
use App\Models\User;
use App\Models\Workspaces\Workspace;
use Database\Factories\Billing\CreditPackFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'workspace_id',
    'purchased_by',
    'pack_key',
    'credits_amount',
    'price_cents',
    'currency',
    'gateway',
    'checkout_reference',
    'payment_reference',
    'status',
    'purchased_at',
])]
class CreditPack extends Model
{
    /** @use HasFactory<CreditPackFactory> */
    use HasFactory, HasUuids;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => CreditPackStatus::Pending,
        'currency' => 'usd',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'gateway' => PaymentGateway::class,
            'status' => CreditPackStatus::class,
            'credits_amount' => 'integer',
            'price_cents' => 'integer',
            'purchased_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function purchasedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'purchased_by');
    }
}
