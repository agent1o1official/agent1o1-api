<?php

namespace Agent1o1\Toolbox\Tests\Credentials\Fixtures;

use Agent1o1\Toolbox\Credentials\Concerns\HasScopedVisibility;
use Agent1o1\Toolbox\Credentials\ConnectorCredentialScope;
use Illuminate\Database\Eloquent\Model;

/**
 * A stored credential whose default is kept per provider, the way the app's
 * AI keys are.
 *
 * @property int $id
 * @property string $workspace_id
 * @property string $provider
 * @property ConnectorCredentialScope $scope
 * @property string|null $created_by
 * @property bool $is_default
 */
class ScopedCredential extends Model
{
    use HasScopedVisibility;

    public $timestamps = false;

    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'scope' => ConnectorCredentialScope::class,
            'is_default' => 'boolean',
        ];
    }

    protected function defaultGroupColumn(): string
    {
        return 'provider';
    }
}
