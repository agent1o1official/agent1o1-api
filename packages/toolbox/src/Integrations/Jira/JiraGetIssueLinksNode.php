<?php

namespace Agent1o1\Toolbox\Integrations\Jira;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Issue Links', 'Lists the issues linked to an issue, and how.', ActionEffect::Read)]
class JiraGetIssueLinksNode extends AbstractJiraNode
{
    protected function configFields(): array
    {
        return [
            ...$this->siteFields(),
            'issue' => Field::required(Field::text('Issue', 'The issue key, e.g. APP-123.', 'APP-123')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $answer = $this->request($run, $config, 'GET', '/issue/'.rawurlencode($this->issueKey($config)), ['fields' => 'issuelinks']);

        $links = [];

        foreach ((array) data_get($answer, 'fields.issuelinks', []) as $link) {
            $outward = isset($link['outwardIssue']);
            $other = (array) ($link[$outward ? 'outwardIssue' : 'inwardIssue'] ?? []);

            $links[] = [
                'id' => $link['id'] ?? null,
                'type' => data_get($link, 'type.name'),
                'relationship' => data_get($link, 'type.'.($outward ? 'outward' : 'inward')),
                'direction' => $outward ? 'outward' : 'inward',
                'issue_key' => $other['key'] ?? null,
                'issue_summary' => data_get($other, 'fields.summary'),
                'issue_status' => data_get($other, 'fields.status.name'),
            ];
        }

        return ['links' => $links, 'count' => count($links)];
    }
}
