<?php

namespace Agent1o1\Toolbox\Integrations\Concerns;

use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Metadata\NodeMetadata;
use Agent1o1\Toolbox\Runs\RunContext;
use LogicException;

/**
 * Defaults for SupportsTriggerMode, read from the node's #[Trigger]
 * attribute: its name and description in Triggers & Events, where its items
 * sit in the output, how often it is polled and whether the list comes newest
 * first.
 *
 * Items are identified by their `id` and passed on as they are. A node
 * overrides whichever of these doesn't fit.
 */
trait ActsAsTrigger
{
    /**
     * Where the item list sits in execute()'s output, or null when the output
     * is the list itself.
     */
    protected function triggerItemsPath(): ?string
    {
        return $this->triggerAttribute()->itemsPath;
    }

    /**
     * The name shown in Triggers & Events.
     */
    public function triggerName(): string
    {
        return $this->triggerAttribute()->name;
    }

    /**
     * The description shown in Triggers & Events.
     */
    public function triggerDescription(): string
    {
        return $this->triggerAttribute()->description;
    }

    /**
     * The items under triggerItemsPath(), ignoring anything that isn't an
     * item.
     */
    public function triggerItems(array $output, array $config): array
    {
        $items = $this->triggerItemsPath() === null ? $output : data_get($output, $this->triggerItemsPath(), []);

        return array_values(array_filter((array) $items, 'is_array'));
    }

    /**
     * The item's `id`.
     */
    public function triggerItemId(array $item): string
    {
        return (string) ($item['id'] ?? '');
    }

    /**
     * The item as it is.
     */
    public function expandTriggerItem(RunContext $run, array $config, array $item): array
    {
        return $item;
    }

    /**
     * Every five minutes, unless #[Trigger] says otherwise.
     */
    public function triggerPollMinutes(): int
    {
        return $this->triggerAttribute(required: false)->pollMinutes ?? 5;
    }

    /**
     * The node's own config.
     */
    public function triggerReadConfig(array $config): array
    {
        return $config;
    }

    /**
     * Oldest first, unless #[Trigger] says otherwise.
     */
    public function triggerListsNewestFirst(): bool
    {
        return $this->triggerAttribute(required: false)->newestFirst ?? false;
    }

    /**
     * @return ($required is true ? Trigger : Trigger|null)
     */
    private function triggerAttribute(bool $required = true): ?Trigger
    {
        $trigger = NodeMetadata::describes(static::class) ? NodeMetadata::for(static::class)->trigger : null;

        if ($trigger === null && $required) {
            throw new LogicException('['.static::class.'] acts as a trigger but has no #[Trigger] attribute.');
        }

        return $trigger;
    }
}
