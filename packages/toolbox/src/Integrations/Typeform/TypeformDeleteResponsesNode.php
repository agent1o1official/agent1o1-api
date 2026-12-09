<?php

namespace Agent1o1\Toolbox\Integrations\Typeform;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Delete Responses', 'Deletes responses from a form by their tokens (up to 1000). This can\'t be undone.', ActionEffect::Destructive)]
class TypeformDeleteResponsesNode extends AbstractTypeformNode
{
    protected function configFields(): array
    {
        return [
            'form_id' => Field::required($this->formField()),
            'response_ids' => Field::required(Field::list('Response tokens', 'Up to 1000.', 'a1b2c3d4e5f6')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $form = $this->formId($config);
        $ids = $config['response_ids'] ?? [];
        $ids = array_values(array_unique(array_filter(array_map('trim', array_map('strval', is_array($ids) ? $ids : explode(',', (string) $ids))))));

        if ($ids === [] || count($ids) > 1000) {
            throw new InvalidArgumentException('Give between 1 and 1000 response tokens.');
        }

        $this->typeform($run, $config, 'DELETE', "/forms/{$form}/responses", query: ['included_response_ids' => implode(',', $ids)]);

        return ['deleted' => true, 'form_id' => $form, 'count' => count($ids)];
    }
}
