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

#[Node('List Form Subscribers', 'Lists the people who signed up through a form, newest first. As a trigger it starts the flow for each new signup on that form.', ActionEffect::Read)]
#[Trigger('Kit: Form submitted', 'Starts the flow when someone signs up through a Kit form.', itemsPath: 'subscribers', newestFirst: true)]
class KitListFormSubscribersNode extends AbstractKitNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    protected function configFields(): array
    {
        return [
            'form_id' => Field::required(Field::dynamic('Form', 'kit.forms', 'Pick a form.', 'Newsletter signup', type: 'integer')),
            'added_after' => Field::advanced(Field::datetime('Signed up after')),
            'limit' => Field::integer('Max results', null, 50, 1, 10000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $form = $this->numericId($config, 'form_id', 'The form');
        $subscribers = $this->listAll($run, $config, "/forms/{$form}/subscribers", 'subscribers', [
            'added_after' => filled($config['added_after'] ?? null) ? Carbon::parse((string) $config['added_after'])->utc()->toIso8601String() : null,
            'status' => 'all',
            'sort_order' => 'desc',
        ], $this->limit($config, 50, 10000));

        return ['subscribers' => array_map(fn (array $subscriber): array => [...$this->shapeSubscriber($subscriber), 'added_at' => $subscriber['added_at'] ?? null, 'form_id' => $form], $subscribers), 'count' => count($subscribers)];
    }

    private const int TRIGGER_WINDOW_MINUTES = 360;

    /**
     * The person and the moment: someone can sign up through the same form again.
     */
    public function triggerItemId(array $item): string
    {
        return ($item['id'] ?? '').':'.($item['added_at'] ?? '');
    }

    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'added_after' => now()->subMinutes(self::TRIGGER_WINDOW_MINUTES)->toIso8601String(), 'limit' => 1000];
    }
}
