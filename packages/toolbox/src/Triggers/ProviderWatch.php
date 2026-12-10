<?php

namespace Agent1o1\Toolbox\Triggers;

use Agent1o1\Toolbox\Credentials\ConnectorCredential;
use Agent1o1\Toolbox\Support\AppModels;
use Agent1o1\Toolbox\Support\BecomesAppModel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A registration made with a provider so it tells us when something changes:
 * a Gmail watch, an Outlook subscription, a Drive channel, a GitHub hook.
 *
 * Shared. Every trigger watching the same thing (`resource_key`) through the
 * same connected account uses one watch, so provider calls and quotas grow
 * with what is watched, not with the number of triggers. The watch is renewed
 * before it expires and removed, after a grace period, once no trigger uses
 * it. The app creates the `provider_watches` table and adds the watch's
 * relations.
 *
 * @property string $id
 * @property string $workspace_id
 * @property string|null $credential_id
 * @property string $provider
 * @property string $resource_key
 * @property string|null $external_id
 * @property string|null $secret
 * @property array<string, mixed>|null $meta
 * @property SubscriptionStatus $status
 * @property Carbon|null $expires_at
 * @property Carbon|null $renew_at
 * @property Carbon|null $release_at
 * @property Carbon|null $last_ok_at
 * @property string|null $last_error
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read ConnectorCredential|null $credential
 */
#[Fillable([
    'workspace_id', 'credential_id', 'provider', 'resource_key', 'external_id', 'secret',
    'meta', 'status', 'expires_at', 'renew_at', 'release_at', 'last_ok_at', 'last_error',
])]
#[Hidden(['secret'])]
class ProviderWatch extends Model
{
    use BecomesAppModel, HasUuids;

    protected $table = 'provider_watches';

    /**
     * Defaults for a new watch.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'status' => 'pending',
    ];

    /**
     * The attribute casts.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'secret' => 'encrypted',
            'meta' => 'array',
            'status' => SubscriptionStatus::class,
            'expires_at' => 'datetime',
            'renew_at' => 'datetime',
            'release_at' => 'datetime',
            'last_ok_at' => 'datetime',
        ];
    }

    /**
     * The connected account the watch was made with.
     *
     * @return BelongsTo<covariant ConnectorCredential, $this>
     */
    public function credential(): BelongsTo
    {
        return $this->belongsTo(AppModels::model(ConnectorCredential::class), 'credential_id');
    }
}
