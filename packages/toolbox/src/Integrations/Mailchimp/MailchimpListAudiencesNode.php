<?php

namespace Agent1o1\Toolbox\Integrations\Mailchimp;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Audiences', 'Lists the account\'s audiences with their member counts.', ActionEffect::Read)]
class MailchimpListAudiencesNode extends AbstractMailchimpNode
{
    protected function configFields(): array
    {
        return [
            'limit' => Field::integer('Max results', null, 50, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $lists = $this->listAll($run, $config, '/lists', 'lists', ['sort_field' => 'date_created', 'sort_dir' => 'DESC'], $this->limit($config, 50));

        return ['audiences' => array_map($this->shapeList(...), $lists), 'count' => count($lists)];
    }
}
