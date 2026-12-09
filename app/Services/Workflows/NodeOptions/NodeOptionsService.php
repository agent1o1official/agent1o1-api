<?php

namespace App\Services\Workflows\NodeOptions;

use Agent1o1\Toolbox\Credentials\ResolvesCredentials;
use Agent1o1\Toolbox\Integrations\ConnectorException;
use Agent1o1\Toolbox\Nodes\Discovery\NodeManifest;
use Agent1o1\Toolbox\Nodes\Options\NodeOptionsPage;
use Agent1o1\Toolbox\Nodes\Options\NodeOptionsQuery;
use Agent1o1\Toolbox\Nodes\Options\OptionsSource;
use App\Models\Connectors\Connector;
use App\Models\User;
use App\Models\Workspaces\Workspace;
use App\Services\Workflows\NodeCatalog;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use LogicException;
use RuntimeException;

/**
 * Fills a node field's dropdown in the workflow editor: the spreadsheets,
 * tabs, channels, repos, labels… the member would otherwise have to copy
 * IDs for. The field must declare `x-options` in its node's
 * `configSchema()` (see `Agent1o1\Toolbox\Nodes\Schema\Field::dynamic()`); the source
 * is read from the schema, never from the request, so a caller can only
 * load lists some node actually offers.
 *
 * Connected-account sources use the same credential the node would run
 * with: pinned `credential_id`, else the member's personal default, else
 * the workspace's team default (`ConnectorCredentialResolver`). A raw
 * `access_token` in the request is never used.
 */
class NodeOptionsService
{
    /**
     * Source prefixes that read the workspace or the app itself (timezones)
     * and need no connected account.
     */
    private const array INTERNAL_PREFIXES = ['workspace', 'ai', 'system'];

    /**
     * Source key => class, built on first use.
     *
     * @var array<string, class-string<OptionsSource>>|null
     */
    private ?array $classesBySource = null;

    public function __construct(
        private readonly NodeCatalog $nodeCatalog,
        private readonly ResolvesCredentials $credentials,
        private readonly NodeManifest $manifest,
    ) {}

    /**
     * @param  array<string, mixed>  $config  the node's current (unsaved) config
     *
     * @throws ValidationException when the field has no options, or a field it depends on isn't usable yet
     * @throws ConnectorException when no account is connected, or the provider refuses
     */
    public function load(Workspace $workspace, User $user, string $type, string $field, array $config, ?string $search = null, ?string $cursor = null): NodeOptionsPage
    {
        $node = $this->nodeCatalog->describe($type)
            ?? throw ValidationException::withMessages(['type' => "No node is registered for type [{$type}]."]);

        $properties = $node['config_schema']['properties'] ?? [];
        $options = $properties[$field]['x-options'] ?? null;

        if (! is_array($options) || ! is_string($options['source'] ?? null)) {
            throw ValidationException::withMessages(['field' => "The [{$field}] field of [{$type}] has no options to load."]);
        }

        $source = $options['source'];
        $this->assertDependenciesUsable($properties, $options['depends_on'] ?? [], $config);

        $token = $this->isInternal($source) ? null : $this->token($node['category'], $workspace, $user, $config);

        $query = new NodeOptionsQuery(
            workspaceId: $workspace->id,
            userId: $user->id,
            config: $config,
            token: $token,
            search: $search,
            cursor: $cursor,
            credentialData: $token === null ? [] : $this->credentialData($node['category'], $workspace, $user, $config),
        );

        return app($this->classFor($source))->load($source, $query);
    }

    /**
     * Every source key the discovered `OptionsSource` classes answer.
     *
     * @return list<string>
     */
    public function sourceKeys(): array
    {
        return array_keys($this->classesBySource());
    }

    /**
     * A dependency must be set, and set to a literal: a `{{template}}` only
     * has a value at run time.
     *
     * @param  array<string, array<string, mixed>>  $properties
     * @param  list<string>  $dependsOn
     * @param  array<string, mixed>  $config
     *
     * @throws ValidationException
     */
    private function assertDependenciesUsable(array $properties, array $dependsOn, array $config): void
    {
        foreach ($dependsOn as $dependency) {
            $value = $config[$dependency] ?? null;
            $title = $properties[$dependency]['title'] ?? Str::headline($dependency);

            if (! is_scalar($value) || trim((string) $value) === '') {
                throw ValidationException::withMessages(["config.{$dependency}" => "Choose a {$title} first."]);
            }

            if (str_contains((string) $value, '{{')) {
                throw ValidationException::withMessages(["config.{$dependency}" => "{$title} is set from an earlier step, so this list can't be loaded. Type a value instead."]);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $config
     *
     * @throws ConnectorException
     */
    private function token(string $connectorKey, Workspace $workspace, User $user, array $config): string
    {
        $credentialId = $config['credential_id'] ?? null;

        // A templated account can't be resolved here: fall back to the default.
        if (! is_string($credentialId) || str_contains($credentialId, '{{')) {
            $config['credential_id'] = null;
        }

        try {
            return $this->credentials->accessToken($connectorKey, $workspace->id, $user->id, $config, allowRawToken: false);
        } catch (ConnectorException $e) {
            throw $e;
        } catch (RuntimeException) {
            $app = Connector::where('key', $connectorKey)->value('name') ?? Str::headline($connectorKey);

            throw new ConnectorException("Connect a {$app} account (or choose one in Account) to load this list.");
        }
    }

    /**
     * The account's stored fields (a Twilio account sid, a bot's application
     * id), read only after `token()` has found the account.
     *
     * @param  array<string, mixed>  $config
     * @return array<string, mixed>
     */
    private function credentialData(string $connectorKey, Workspace $workspace, User $user, array $config): array
    {
        $credentialId = $config['credential_id'] ?? null;

        if (! is_string($credentialId) || str_contains($credentialId, '{{')) {
            $config['credential_id'] = null;
        }

        try {
            return $this->credentials->credentialData($connectorKey, $workspace->id, $user->id, $config, markUsed: false);
        } catch (RuntimeException) {
            return [];
        }
    }

    private function isInternal(string $source): bool
    {
        return in_array(Str::before($source, '.'), self::INTERNAL_PREFIXES, true);
    }

    /**
     * @return class-string<OptionsSource>
     */
    private function classFor(string $source): string
    {
        return $this->classesBySource()[$source]
            ?? throw new LogicException("No options source is registered for [{$source}].");
    }

    /**
     * @return array<string, class-string<OptionsSource>>
     */
    private function classesBySource(): array
    {
        if ($this->classesBySource !== null) {
            return $this->classesBySource;
        }

        $map = [];

        foreach ($this->manifest->implementations(OptionsSource::class) as $class) {
            foreach (app($class)->sources() as $source) {
                if (isset($map[$source])) {
                    throw new LogicException("Options source [{$source}] is registered by both [{$map[$source]}] and [{$class}].");
                }

                $map[$source] = $class;
            }
        }

        return $this->classesBySource = $map;
    }
}
