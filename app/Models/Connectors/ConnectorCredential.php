<?php

namespace App\Models\Connectors;

use Agent1o1\Toolbox\Credentials\ConnectorCredential as BaseConnectorCredential;
use App\Models\User;
use App\Models\Workspaces\Workspace;
use Database\Factories\Connectors\ConnectorCredentialFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A workspace's stored secret for a `Connector`: an OAuth token pair or a
 * manually-entered API key/bearer token/basic-auth pair, depending on the
 * owning `Connector::auth_type`. `data` is encrypted at rest via Laravel's
 * `encrypted:array` cast and is `#[Hidden]` so it never round-trips through
 * `toArray()`/`toJson()` by accident: `ConnectorCredentialResource` must
 * still be relied on for API responses, this is a second guard, not the
 * only one.
 *
 * `scope` + `is_default` back Personal/Team credentials and
 * default-account resolution: see `HasScopedVisibility` and
 * `Nodes\Integrations\Concerns\ResolvesConnectorCredential`.
 */
class ConnectorCredential extends BaseConnectorCredential
{
    /** @use HasFactory<ConnectorCredentialFactory> */
    use HasFactory;

    /**
     * The app's ConnectorCredential for one the toolbox hands over.
     */
    public static function of(BaseConnectorCredential $connectorCredential): self
    {
        return $connectorCredential instanceof self ? $connectorCredential : self::query()->findOrFail($connectorCredential->getKey());
    }

    /**
     * @return BelongsTo<Workspace, $this>
     */
    public function workspace(): BelongsTo
    {
        return $this->belongsTo(Workspace::class);
    }

    /**
     * @return BelongsTo<Connector, $this>
     */
    public function connector(): BelongsTo
    {
        return $this->belongsTo(Connector::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Whether the stored access token is past its expiry. An expired token
     * that can be refreshed is still usable: see `isUsable()`.
     */
    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /**
     * An OAuth connection holding a refresh token renews itself
     * (`ConnectorTokens`), so its access token expiring doesn't end it,
     * unless the provider has rejected that refresh token (revoked access,
     * a changed password).
     */
    public function canRefresh(): bool
    {
        return filled($this->data['refresh_token'] ?? null)
            && blank($this->data['refresh_rejected_at'] ?? null)
            && ($this->connector?->isOAuth() ?? false);
    }

    /**
     * Whether the connection can be used right now, refreshing if needed:
     * what "connected" means to anyone choosing an account.
     */
    public function isUsable(): bool
    {
        return ! $this->isExpired() || $this->canRefresh();
    }
}
