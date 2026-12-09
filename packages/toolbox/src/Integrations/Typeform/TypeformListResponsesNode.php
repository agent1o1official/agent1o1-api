<?php

namespace Agent1o1\Toolbox\Integrations\Typeform;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use Illuminate\Support\Carbon;

#[Node('List Responses', 'Lists a form\'s responses, newest first, each answer next to its question. As a trigger it starts the flow for each new submission, instantly when the form is named.', ActionEffect::Read)]
#[Trigger('Typeform: New response', 'Starts the flow when someone submits a Typeform, with every answer next to its question.', itemsPath: 'responses', newestFirst: true)]
class TypeformListResponsesNode extends AbstractTypeformNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    /**
     * How far back a poll looks for responses made since it last ran.
     */
    private const int TRIGGER_WINDOW_MINUTES = 360;

    protected function configFields(): array
    {
        return [
            'form_id' => Field::required($this->formField()),
            'status' => Field::select('Which', ['completed' => 'Submitted', 'partial' => 'Started but not submitted', 'all' => 'Both'], null, 'completed'),
            'since' => Field::advanced(Field::datetime('Submitted after', 'Only responses at or after this time.')),
            'until' => Field::advanced(Field::datetime('Submitted before', 'Only responses at or before this time.')),
            'query' => Field::advanced(Field::text('Contains', 'Only responses with this text in an answer.')),
            'limit' => Field::integer('Max results', null, 25, 1, 5000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $form = $this->formId($config);
        $status = (string) ($config['status'] ?? 'completed');

        $responses = $this->readResponses($run, $config, $form, [
            'completed' => $status === 'completed' ? 'true' : ($status === 'partial' ? 'false' : null),
            'since' => filled($config['since'] ?? null) ? Carbon::parse((string) $config['since'])->utc()->toIso8601String() : null,
            'until' => filled($config['until'] ?? null) ? Carbon::parse((string) $config['until'])->utc()->toIso8601String() : null,
            'query' => filled($config['query'] ?? null) ? (string) $config['query'] : null,
            'sort' => 'submitted_at,desc',
        ], $this->limit($config, 25, 5000));

        $questions = $responses === [] ? [] : $this->questions($run, $config, $form);

        return ['responses' => array_map(fn (array $response): array => [...$this->shapeResponse($response, $questions), 'form_id' => $form], $responses), 'count' => count($responses), 'form_id' => $form];
    }

    /**
     * A response's token: it never changes and is unique to the response.
     */
    public function triggerItemId(array $item): string
    {
        return (string) ($item['token'] ?? $item['response_id'] ?? '');
    }

    /**
     * Submitted responses of the last few hours, with a wide page.
     */
    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'status' => $config['status'] ?? 'completed', 'since' => now()->subMinutes(self::TRIGGER_WINDOW_MINUTES)->toIso8601String(), 'limit' => 1000];
    }
}
