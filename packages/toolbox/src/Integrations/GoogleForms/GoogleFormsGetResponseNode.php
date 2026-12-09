<?php

namespace Agent1o1\Toolbox\Integrations\GoogleForms;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Response', 'Reads one response, with every answer next to its question.', ActionEffect::Read)]
class GoogleFormsGetResponseNode extends AbstractGoogleFormsNode
{
    protected function configFields(): array
    {
        return [
            'form_id' => Field::required($this->formField()),
            'response_id' => Field::required(Field::text('Response ID', 'The "response_id" from List Responses or a trigger.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $response = $this->googleFormsClient($run, $config)->get($this->formPath($config).'/responses/'.rawurlencode((string) $config['response_id']));

        return $this->response($response, $this->questionTitles($this->fetchForm($run, $config)));
    }
}
