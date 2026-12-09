<?php

namespace Agent1o1\Toolbox\Integrations\Kit;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use Illuminate\Support\Carbon;

#[Node('List Tagged Subscribers', 'Lists the subscribers with a tag, most recently tagged first. As a trigger it starts the flow whenever someone gets the tag.', ActionEffect::Read)]
#[Trigger('Kit: Tag added', 'Starts the flow when a subscriber gets a Kit tag.', itemsPath: 'subscribers', newestFirst: true)]
class KitListTaggedSubscribersNode extends AbstractKitNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    protected function configFields(): array
    {
        return [
            'tag_id' => Field::required($this->tagField()),
            'tagged_after' => Field::advanced(Field::datetime('Tagged after', 'Only people tagged at or after this time.')),
            'limit' => Field::integer('Max results', null, 50, 1, 10000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $tag = $this->numericId($config, 'tag_id', 'The tag');
        $subscribers = $this->listAll($run, $config, "/tags/{$tag}/subscribers", 'subscribers', [
            'tagged_after' => filled($config['tagged_after'] ?? null) ? Carbon::parse((string) $config['tagged_after'])->utc()->toIso8601String() : null,
            'status' => 'all',
            'sort_order' => 'desc',
        ], $this->limit($config, 50, 10000));

        return ['subscribers' => array_map(fn (array $subscriber): array => [...$this->shapeSubscriber($subscriber), 'tagged_at' => $subscriber['tagged_at'] ?? null, 'tag_id' => $tag], $subscribers), 'count' => count($subscribers)];
    }

    private const int TRIGGER_WINDOW_MINUTES = 360;

    /**
     * The person and the moment of tagging: a tag can be removed and put on again.
     */
    public function triggerItemId(array $item): string
    {
        return ($item['id'] ?? '').':'.($item['tagged_at'] ?? '');
    }

    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'tagged_after' => now()->subMinutes(self::TRIGGER_WINDOW_MINUTES)->toIso8601String(), 'limit' => 1000];
    }
}
