<?php

namespace Agent1o1\Toolbox\Integrations\Zoho;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Add Note', 'Adds a note to a lead, contact, account, deal or other record.', ActionEffect::External)]
class ZohoAddNoteNode extends AbstractZohoNode
{
    protected function configFields(): array
    {
        return [
            'module' => Field::required(Field::dynamic('On a', 'zoho.modules', null, 'Leads', allowCustom: true)),
            'record_id' => Field::required(Field::text('Record id', 'An id from a previous step.')),
            'title' => Field::advanced(Field::text('Title')),
            'content' => Field::required(Field::textarea('Note')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $module = $this->apiName((string) ($config['module'] ?? ''));
        $id = $this->recordId($config);

        $row = $this->written($this->zoho($run, $config, 'POST', '/Notes', [], ['data' => [array_filter([
            'Note_Title' => filled($config['title'] ?? null) ? trim((string) $config['title']) : null,
            'Note_Content' => $this->requiredString($config, 'content', 'The note'),
            'Parent_Id' => ['id' => $id, 'module' => ['api_name' => $module]],
        ], fn (mixed $value): bool => $value !== null)]]));

        return ['id' => data_get($row, 'details.id'), 'module' => $module, 'record_id' => $id];
    }
}
