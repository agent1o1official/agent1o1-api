<?php

namespace Agent1o1\Toolbox\Integrations\GoogleForms;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Form', 'Reads a form\'s title, link and questions.', ActionEffect::Read)]
class GoogleFormsGetFormNode extends AbstractGoogleFormsNode
{
    protected function configFields(): array
    {
        return [
            'form_id' => Field::required($this->formField()),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $form = $this->fetchForm($run, $config);
        $questions = [];

        foreach ($this->questionTitles($form) as $id => $title) {
            $questions[] = ['question_id' => (string) $id, 'question' => $title];
        }

        return [
            'form_id' => $form['formId'] ?? $config['form_id'],
            'title' => $form['info']['title'] ?? null,
            'description' => $form['info']['description'] ?? null,
            'responder_url' => $form['responderUri'] ?? null,
            'questions' => $questions,
        ];
    }
}
