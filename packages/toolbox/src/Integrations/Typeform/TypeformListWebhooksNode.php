<?php

namespace Agent1o1\Toolbox\Integrations\Typeform;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Webhooks', 'Lists the webhooks set on a form, including the ones this app manages for instant triggers.', ActionEffect::Read)]
class TypeformListWebhooksNode extends AbstractTypeformNode
{
    protected function configFields(): array
    {
        return [
            'form_id' => Field::required($this->formField()),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $form = $this->formId($config);
        $items = array_values(array_filter((array) data_get((array) $this->typeform($run, $config, 'GET', "/forms/{$form}/webhooks"), 'items', []), 'is_array'));

        return ['webhooks' => array_map(fn (array $hook): array => ['tag' => $hook['tag'] ?? null, 'url' => $hook['url'] ?? null, 'enabled' => $hook['enabled'] ?? null, 'verify_ssl' => $hook['verify_ssl'] ?? null, 'created_at' => $hook['created_at'] ?? null], $items), 'count' => count($items), 'form_id' => $form];
    }
}
