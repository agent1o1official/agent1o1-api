<?php

namespace Agent1o1\Toolbox\Integrations\Mailchimp;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Segments', 'Lists an audience\'s segments and tags with their member counts.', ActionEffect::Read)]
class MailchimpListSegmentsNode extends AbstractMailchimpNode
{
    protected function configFields(): array
    {
        return [
            'list_id' => Field::required($this->audienceField()),
            'type' => Field::select('Kind', ['any' => 'Any', 'static' => 'Tags and static segments', 'saved' => 'Saved segments', 'fuzzy' => 'Automatic'], null, 'any'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $type = (string) ($config['type'] ?? 'any');
        $segments = $this->listAll($run, $config, '/lists/'.$this->listId($config).'/segments', 'segments', ['type' => $type !== 'any' && $type !== '' ? $type : null], 1000);

        return ['segments' => array_map(fn (array $segment): array => ['id' => $segment['id'] ?? null, 'name' => $segment['name'] ?? null, 'type' => $segment['type'] ?? null, 'member_count' => $segment['member_count'] ?? null, 'created_at' => $segment['created_at'] ?? null], $segments), 'count' => count($segments)];
    }
}
