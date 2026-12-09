<?php

namespace App\Services\Workflows;

use Agent1o1\NodeKit\Lock\DescribesNodes;
use App\Contracts\ChecksConnectorCredential;
use App\Contracts\DeclaresEffect;
use App\Contracts\NodeContract;
use App\Contracts\SupportsTriggerMode;
use ReflectionClass;
use ReflectionMethod;
use Throwable;

/**
 * Describes every built-in node for the node lock file: everything saved
 * workflows, agents and the editor rely on. If any of it changes, the lock
 * check fails.
 *
 * The schema's own keys and its `required` list are compared in any order,
 * because their order means nothing (unlike the order of `properties`, which
 * is the order the editor draws the fields in), and a schema without
 * `required` means the same as one with an empty list.
 */
class NodeLockDescriber implements DescribesNodes
{
    public function __construct(private readonly NodeRegistry $registry) {}

    public function describeNodes(): array
    {
        $described = [];

        foreach ($this->registry->connectors() as $type => $class) {
            $node = $this->registry->resolve($type);
            $descriptor = NodeDescriptor::fromNode($type, $node);

            $described[$type] = [
                'source' => $class,
                'name' => $descriptor->name,
                'description' => [
                    'type' => $node->type(),
                    'category' => $descriptor->category,
                    'name' => $descriptor->name,
                    'description' => $descriptor->description,
                    'config_schema' => $this->canonicalSchema($descriptor->configSchema),
                    'output_schema' => $descriptor->outputSchema,
                    'icon' => $descriptor->icon,
                    'requires_connector' => $descriptor->requiresConnector,
                    'is_trigger_node' => $descriptor->isTriggerNode,
                    'supports_trigger_mode' => $descriptor->supportsTriggerMode,
                    'listed' => $descriptor->listed,
                    'trigger_name' => $descriptor->triggerName,
                    'trigger_description' => $descriptor->triggerDescription,
                    'trigger' => $node instanceof SupportsTriggerMode ? $this->triggerBehaviour($node) : null,
                    'effect' => $this->effect($node),
                    'contracts' => $this->contracts($node),
                ],
            ];
        }

        return $described;
    }

    /**
     * @param  array<string, mixed>  $schema
     * @return array<string, mixed>
     */
    private function canonicalSchema(array $schema): array
    {
        $required = (array) ($schema['required'] ?? []);
        sort($required);
        $schema = [...$schema, 'required' => $required];
        ksort($schema);

        return $schema;
    }

    /**
     * @return array<string, mixed>
     */
    private function triggerBehaviour(SupportsTriggerMode $node): array
    {
        $itemsPath = method_exists($node, 'triggerItemsPath')
            ? (new ReflectionMethod($node, 'triggerItemsPath'))->invoke($node)
            : null;

        return [
            'items_path' => $itemsPath,
            'poll_minutes' => $node->triggerPollMinutes(),
            'newest_first' => $node->triggerListsNewestFirst(),
        ];
    }

    /**
     * The effect with an empty config, or `dynamic` when the node can't say
     * without one.
     */
    private function effect(NodeContract $node): ?string
    {
        if (! $node instanceof DeclaresEffect) {
            return null;
        }

        try {
            return $node->effect([])->value;
        } catch (Throwable) {
            return 'dynamic';
        }
    }

    /**
     * The app contracts the node fulfils, which decide how the engine treats
     * it. `ChecksConnectorCredential` belongs to the integration (it checks a
     * connected account, not what a node does), so it is left out.
     *
     * @return list<string>
     */
    private function contracts(NodeContract $node): array
    {
        $contracts = array_values(array_filter(
            (new ReflectionClass($node))->getInterfaceNames(),
            fn (string $interface): bool => str_starts_with($interface, 'App\\Contracts\\') && $interface !== ChecksConnectorCredential::class,
        ));
        sort($contracts);

        return $contracts;
    }
}
