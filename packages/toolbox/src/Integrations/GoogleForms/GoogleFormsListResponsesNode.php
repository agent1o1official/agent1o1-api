<?php

namespace Agent1o1\Toolbox\Integrations\GoogleForms;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Responses', 'Lists a form\'s responses, with every answer next to its question.', ActionEffect::Read)]
#[Trigger('Google Forms: New response', 'Starts the flow when someone submits the form.', itemsPath: 'responses')]
class GoogleFormsListResponsesNode extends AbstractGoogleFormsNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    protected function configFields(): array
    {
        return [
            'form_id' => Field::required($this->formField()),
            'submitted_after' => Field::datetime('Submitted after', 'Only responses submitted after this time.'),
            'max_results' => Field::integer('Max results', null, 50, 1, 5000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $after = trim((string) ($config['submitted_after'] ?? ''));

        $responses = $this->googleFormsClient($run, $config)->get($this->formPath($config).'/responses', [
            'pageSize' => $config['max_results'] ?? 50,
            'filter' => $after !== '' ? 'timestamp > '.$after : null,
        ]);

        // The form is read only to name the questions: a poll with nothing new skips it.
        $list = array_values(array_filter((array) ($responses['responses'] ?? []), 'is_array'));
        $titles = $list === [] ? [] : $this->questionTitles($this->fetchForm($run, $config));

        return [
            'responses' => array_map(fn (array $response): array => $this->response($response, $titles), $list),
        ];
    }

    /**
     * A response's id is its stable id.
     */
    public function triggerItemId(array $item): string
    {
        return (string) ($item['response_id'] ?? '');
    }

    /**
     * Read the responses of the last day, not all of them: a form with years
     * of answers would be read in full on every poll. A response already
     * seen is never run twice, so the window only has to outlast any gap
     * between polls.
     */
    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'max_results' => 500, 'submitted_after' => now()->subDay()->utc()->format('Y-m-d\TH:i:s\Z')];
    }
}
