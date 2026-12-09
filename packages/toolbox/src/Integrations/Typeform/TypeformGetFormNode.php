<?php

namespace Agent1o1\Toolbox\Integrations\Typeform;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Form', 'Gets a form: its title, link, settings and every question with its id and ref.', ActionEffect::Read)]
class TypeformGetFormNode extends AbstractTypeformNode
{
    protected function configFields(): array
    {
        return [
            'form_id' => Field::required($this->formField()),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->formId($config);
        $form = (array) $this->typeform($run, $config, 'GET', "/forms/{$id}");
        $questions = $this->questions($run, $config, $id);

        return [
            ...$this->shapeForm($form),
            'questions' => array_map(fn (string $fieldId, array $question): array => ['field_id' => $fieldId, ...$question], array_keys($questions), $questions),
            'question_count' => count($questions),
            'welcome_screens' => count((array) ($form['welcome_screens'] ?? [])),
            'thank_you_screens' => count((array) ($form['thankyou_screens'] ?? [])),
            'hidden_fields' => array_values((array) ($form['hidden'] ?? [])),
        ];
    }
}
