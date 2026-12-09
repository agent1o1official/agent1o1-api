<?php

namespace Agent1o1\Toolbox\Integrations\Jira;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Comments', 'Lists the comments on an issue.', ActionEffect::Read)]
class JiraListCommentsNode extends AbstractJiraNode
{
    protected function configFields(): array
    {
        return [
            ...$this->siteFields(),
            'issue' => Field::required(Field::text('Issue', 'The issue key, e.g. APP-123.', 'APP-123')),
            'newest_first' => Field::boolean('Newest first'),
            'limit' => Field::integer('Max results', null, 50, 1, 500),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $comments = $this->listPages($run, $config, '/issue/'.rawurlencode($this->issueKey($config)).'/comment', ['orderBy' => ($config['newest_first'] ?? false) === true ? '-created' : 'created'], 'comments', $this->limit($config, 50, 500));

        return ['comments' => array_map($this->shapeComment(...), $comments), 'count' => count($comments)];
    }
}
