<?php

namespace Agent1o1\Toolbox\Credentials;

use Agent1o1\Toolbox\Credentials\Concerns\HasScopedVisibility;
use Agent1o1\Toolbox\Support\BecomesAppModel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * A workspace's stored secret for a connector: an OAuth token pair or a
 * manually entered API key, bearer token or basic-auth pair. `data` is
 * encrypted at rest and hidden from `toArray()`/`toJson()`. The app creates
 * the `connector_credentials` table and adds the connector and owner
 * relations; get a working access token through `AccessTokens`.
 *
 * @property string $id
 * @property string $workspace_id
 * @property string $connector_id
 * @property string|null $created_by
 * @property string|null $name
 * @property string|null $account_label
 * @property array<string, mixed> $data
 * @property ConnectorCredentialScope $scope
 * @property bool $is_default
 * @property Carbon|null $last_used_at
 * @property Carbon|null $expires_at
 * @property Carbon|null $last_tested_at
 * @property bool|null $last_test_ok
 * @property string|null $last_test_message
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 */
#[Fillable(['workspace_id', 'connector_id', 'created_by', 'scope', 'is_default', 'name', 'account_label', 'data', 'last_used_at', 'expires_at'])]
#[Hidden(['data'])]
class ConnectorCredential extends Model
{
    use BecomesAppModel, HasScopedVisibility, HasUuids, SoftDeletes;

    protected $table = 'connector_credentials';

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'scope' => 'team',
        'is_default' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'scope' => ConnectorCredentialScope::class,
            'is_default' => 'boolean',
            'data' => 'encrypted:array',
            'last_used_at' => 'datetime',
            'last_tested_at' => 'datetime',
            'last_test_ok' => 'boolean',
            'expires_at' => 'datetime',
        ];
    }

    protected function defaultGroupColumn(): string
    {
        return 'connector_id';
    }
}
