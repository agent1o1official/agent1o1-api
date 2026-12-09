<?php

namespace Agent1o1\Toolbox\Integrations\GoogleForms;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Form', 'Creates a form with short-answer or paragraph questions.', ActionEffect::Write)]
class GoogleFormsCreateFormNode extends AbstractGoogleFormsNode
{
    protected function configFields(): array
    {
        return [
            'title' => Field::required(Field::text('Title', 'Shown to people filling in the form.', 'Customer feedback')),
            'description' => Field::textarea('Description'),
            'questions' => Field::list('Questions', 'One question per row. Each becomes a short-answer question.', 'What did you like most?'),
            'paragraph_questions' => Field::boolean('Use paragraph answers', 'Let people write longer answers.'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $title = (string) $config['title'];

        // A new form takes only its title; everything else goes in a second request.
        $form = $this->googleFormsClient($run, $config)->post('/forms', ['info' => ['title' => $title, 'documentTitle' => $title]]);
        $formId = rawurlencode((string) $form['formId']);

        $requests = [];
        $description = trim((string) ($config['description'] ?? ''));

        if ($description !== '') {
            $requests[] = ['updateFormInfo' => ['info' => ['description' => $description], 'updateMask' => 'description']];
        }

        $questions = array_values(array_filter(array_map(fn (mixed $question): string => trim((string) $question), (array) ($config['questions'] ?? []))));

        foreach ($questions as $index => $question) {
            $requests[] = ['createItem' => [
                'item' => [
                    'title' => $question,
                    'questionItem' => ['question' => ['textQuestion' => ['paragraph' => (bool) ($config['paragraph_questions'] ?? false)]]],
                ],
                'location' => ['index' => $index],
            ]];
        }

        if ($requests !== []) {
            $this->googleFormsClient($run, $config)->post("/forms/{$formId}:batchUpdate", ['requests' => $requests]);
        }

        return [
            'form_id' => $form['formId'],
            'title' => $form['info']['title'] ?? $title,
            'responder_url' => $form['responderUri'] ?? null,
            'edit_url' => 'https://docs.google.com/forms/d/'.$form['formId'].'/edit',
            'question_count' => count($questions),
        ];
    }
}
