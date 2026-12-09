<?php

namespace Agent1o1\Toolbox\Integrations\Zoho;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Create Record (any module)', 'Creates a record in any module, standard or custom, from a JSON map of fields.', ActionEffect::External)]
class ZohoCreateRecordNode extends AbstractZohoNode
{
    protected function configFields(): array
    {
        return [
            'module' => Field::required(Field::dynamic('Module', 'zoho.modules', null, 'Leads', allowCustom: true)),
            'fields' => Field::required(Field::json('Fields (JSON)', 'By API name, e.g. {"Last_Name": "Lovelace", "Company": "Acme"}. A lookup is {"id": "…"}.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $module = $this->apiName((string) ($config['module'] ?? ''));
        $fields = $this->writeFields($config, []);

        if ($fields === []) {
            throw new InvalidArgumentException('Give at least one field.');
        }

        $row = $this->written($this->zoho($run, $config, 'POST', "/{$module}", [], ['data' => [$fields]]));

        return ['id' => data_get($row, 'details.id'), 'module' => $module];
    }
}
