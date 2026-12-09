<?php

namespace Agent1o1\Toolbox\Integrations\Zoho;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Notes', 'Lists the notes on a record.', ActionEffect::Read)]
class ZohoListNotesNode extends AbstractZohoNode
{
    protected function configFields(): array
    {
        return [
            'module' => Field::required(Field::dynamic('On a', 'zoho.modules', null, 'Leads', allowCustom: true)),
            'record_id' => Field::required(Field::text('Record id', 'An id from a previous step.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $module = $this->apiName((string) ($config['module'] ?? ''));
        $id = $this->recordId($config);
        $response = $this->zohoResponse($run, $config, 'GET', "/{$module}/{$id}/Notes", ['fields' => 'Note_Title,Note_Content,Created_Time,Owner']);

        if ($response->status() !== 204) {
            $this->assertOk($response);
        }

        $notes = array_values(array_filter((array) ($response->json('data') ?? []), 'is_array'));

        return ['notes' => array_map(fn (array $note): array => ['id' => isset($note['id']) ? (string) $note['id'] : null, 'title' => $note['Note_Title'] ?? null, 'content' => $note['Note_Content'] ?? null, 'created_at' => $note['Created_Time'] ?? null, 'author' => data_get($note, 'Owner.name')], $notes), 'count' => count($notes)];
    }
}
