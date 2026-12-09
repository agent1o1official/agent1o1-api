<?php

namespace Agent1o1\Toolbox\Integrations\Pipedrive;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Update Deal', 'Changes a deal. Only what is filled in changes.', ActionEffect::Write)]
class PipedriveUpdateDealNode extends AbstractPipedriveNode
{
    protected function configFields(): array
    {
        return [
            'record_id' => Field::required(Field::text('Deal id', 'The id from a previous step (a number).')),
            'title' => Field::text('Title', null, 'Acme annual plan'),
            'value' => Field::text('Value', 'A number.', '4800'),
            'currency' => Field::advanced(Field::text('Currency', 'A code like EUR. Empty uses the account\'s.', 'EUR')),
            'person_id' => Field::advanced(Field::text('Person id', 'A number, from a previous step.')),
            'org_id' => Field::advanced(Field::text('Organization id', 'A number, from a previous step.')),
            'pipeline_id' => Field::advanced(Field::dynamic('Pipeline', 'pipedrive.pipelines', null, 'Sales')),
            'stage_id' => Field::advanced(Field::dynamic('Stage', 'pipedrive.stages', null, 'Qualified', dependsOn: ['pipeline_id'])),
            'status' => Field::advanced(Field::select('Status', ['open' => 'Open', 'won' => 'Won', 'lost' => 'Lost'])),
            'expected_close_date' => Field::advanced(Field::text('Expected close', 'A day, like 2026-03-31.')),
            'probability' => Field::advanced(Field::integer('Probability (%)', null, null, 0, 100)),
            'owner_id' => $this->userField(),
            'custom_fields' => $this->customFieldsField(),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->numericId($config, 'record_id', 'The deal');
        $body = array_filter([
            'title' => filled($config['title'] ?? null) ? trim((string) $config['title']) : null,
            'value' => $this->amount($config),
            'currency' => filled($config['currency'] ?? null) ? strtoupper(trim((string) $config['currency'])) : null,
            'person_id' => $this->optionalId($config, 'person_id', 'The person'),
            'org_id' => $this->optionalId($config, 'org_id', 'The organization'),
            'pipeline_id' => $this->optionalId($config, 'pipeline_id', 'The pipeline'),
            'stage_id' => $this->optionalId($config, 'stage_id', 'The stage'),
            'status' => in_array($config['status'] ?? null, ['open', 'won', 'lost'], true) ? $config['status'] : null,
            'expected_close_date' => $this->day($config, 'expected_close_date'),
            'probability' => is_numeric($config['probability'] ?? null) ? (int) $config['probability'] : null,
            'user_id' => $this->optionalId($config, 'owner_id', 'The owner'),
            ...$this->customFields($config),
        ], fn (mixed $value): bool => $value !== null);

        if ($body === []) {
            throw new InvalidArgumentException('Change at least one thing.');
        }

        return $this->shapeRecord((array) ($this->pipedrive($run, $config, 'PUT', "/deals/{$id}", [], $body)['data'] ?? []));
    }
}
