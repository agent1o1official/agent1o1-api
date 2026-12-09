<?php

namespace Agent1o1\Toolbox\Integrations\Airtable;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Create or Update Record', 'Updates the record whose chosen fields match, or adds a new one if none does. Safe to run twice.', ActionEffect::Write)]
class AirtableUpsertRecordNode extends AbstractAirtableNode
{
    protected function configFields(): array
    {
        return [
            'base_id' => Field::required($this->baseField()),
            'table' => Field::required($this->tableField()),
            'fields' => Field::required(Field::json('Fields (JSON)', 'Field names and values, e.g. {"Name": "Ada", "Status": "Todo"}.')),
            'match_fields' => Field::required(Field::list('Match on', 'The field names that identify the record, e.g. Email. They must be in Fields.', 'Email')),
            'typecast' => Field::advanced(Field::boolean('Convert values', 'Let Airtable turn text into the field\'s type (a date, a number, a new select option).', true)),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $fields = $this->fields($config);
        $match = array_values(array_unique(array_filter(array_map(fn (mixed $name): string => trim((string) $name), (array) ($config['match_fields'] ?? [])))));

        if ($match === [] || count($match) > 3) {
            throw new InvalidArgumentException('Give one to three fields to match on.');
        }

        foreach ($match as $name) {
            if (! array_key_exists($name, $fields)) {
                throw new InvalidArgumentException("The match field \"{$name}\" must also be in Fields.");
            }
        }

        $result = $this->airtable($run, $config, 'PATCH', $this->tablePath($config), [], ['records' => [['fields' => $fields]], 'typecast' => (bool) ($config['typecast'] ?? true), 'performUpsert' => ['fieldsToMergeOn' => $match]]);
        $record = (array) (($result['records'] ?? [])[0] ?? []);

        return [...$this->shapeRecord($record), 'created' => in_array($record['id'] ?? null, (array) ($result['createdRecords'] ?? []), true)];
    }
}
