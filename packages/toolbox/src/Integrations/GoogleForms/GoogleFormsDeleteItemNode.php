<?php

namespace Agent1o1\Toolbox\Integrations\GoogleForms;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Delete Question', 'Removes a question (or section) from a form, found by its title, item id or question id. Answers already given to it stay in the responses.', ActionEffect::Destructive)]
class GoogleFormsDeleteItemNode extends AbstractGoogleFormsNode
{
    protected function configFields(): array
    {
        return [
            'form_id' => Field::required($this->formField()),
            'item' => Field::required(Field::text('Question', 'Its exact title, item id or question id.', 'What did you like most?')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $wanted = trim((string) ($config['item'] ?? ''));

        if ($wanted === '') {
            throw new InvalidArgumentException('The question to delete is required.');
        }

        $items = array_values((array) ($this->fetchForm($run, $config)['items'] ?? []));
        $matches = array_keys(array_filter($items, fn (array $item): bool => in_array($wanted, [(string) ($item['itemId'] ?? ''), (string) ($item['title'] ?? ''), (string) ($item['questionItem']['question']['questionId'] ?? '')], true)));

        if ($matches === []) {
            throw new InvalidArgumentException("No question matches \"{$wanted}\" in this form.");
        }

        if (count($matches) > 1) {
            throw new InvalidArgumentException("More than one question matches \"{$wanted}\": use its item id.");
        }

        $this->googleFormsClient($run, $config)->post($this->formPath($config).':batchUpdate', ['requests' => [['deleteItem' => ['location' => ['index' => $matches[0]]]]]]);

        return ['deleted' => true, 'form_id' => (string) $config['form_id'], 'title' => $items[$matches[0]]['title'] ?? null, 'position' => $matches[0]];
    }
}
