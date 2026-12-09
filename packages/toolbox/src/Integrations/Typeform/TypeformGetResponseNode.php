<?php

namespace Agent1o1\Toolbox\Integrations\Typeform;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use RuntimeException;

#[Node('Get Response', 'Gets one response by its token, each answer next to its question.', ActionEffect::Read)]
class TypeformGetResponseNode extends AbstractTypeformNode
{
    protected function configFields(): array
    {
        return [
            'form_id' => Field::required($this->formField()),
            'response_id' => Field::required(Field::text('Response token', 'The token or response_id of a response.', 'a1b2c3d4e5f6')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $form = $this->formId($config);
        $token = $this->requiredString($config, 'response_id', 'The response token');
        $found = (array) $this->typeform($run, $config, 'GET', "/forms/{$form}/responses", query: ['included_response_ids' => $token, 'page_size' => 1]);
        $response = $found['items'][0] ?? null;

        if (! is_array($response)) {
            throw new RuntimeException("Typeform has no response \"{$token}\" on this form.");
        }

        return [...$this->shapeResponse($response, $this->questions($run, $config, $form)), 'form_id' => $form];
    }
}
