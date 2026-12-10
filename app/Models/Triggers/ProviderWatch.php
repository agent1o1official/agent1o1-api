<?php

namespace App\Models\Triggers;

use Agent1o1\Toolbox\Triggers\ProviderWatch as BaseProviderWatch;
use App\Models\Connectors\ConnectorCredential;
use App\Models\Workspaces\Workspace;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A provider watch as the app knows it: its workspace, the connected account
 * it was made with, and the trigger subscriptions that share it.
 *
 * @see docs/APP_TRIGGERS_PLAN.md "Share everything that can be shared"
 *
 * @property-read ConnectorCredential|null $credential
 */
class ProviderWatch extends BaseProviderWatch
{
    /**
     * The app's ProviderWatch for one the toolbox hands over.
     */
    public static function of(BaseProviderWatch $providerWatch): self
    {
        return $providerWatch instanceof self ? $providerWatch : self::query()->findOrFail($providerWatch->getKey());
    }

    /**
     * The workspace the watch belongs to.
     *
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * The connected account the watch was made with.
     *
     * @return BelongsTo<ConnectorCredential, $this>
     */
    public function credential(): BelongsTo
    {
        return $this->belongsTo(ConnectorCredential::class, 'credential_id');
    }

    /**
     * The trigger subscriptions that use this watch.
     *
     * @return HasMany<TriggerSubscription, $this>
     */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(TriggerSubscription::class, 'watch_id');
    }
}
