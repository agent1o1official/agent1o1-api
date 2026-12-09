<?php

namespace Agent1o1\Toolbox\Integrations\Jira;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Issue Link', 'Links two issues, e.g. one blocks the other or one duplicates the other.', ActionEffect::Write)]
class JiraCreateIssueLinkNode extends AbstractJiraNode
{
    protected function configFields(): array
    {
        return [
            ...$this->siteFields(),
            'issue' => Field::required(Field::text('Issue', 'The issue key, e.g. APP-123.', 'APP-123')),
            'link_type' => Field::required(Field::dynamic('Link type', 'jira.link_types', 'The kind of link, e.g. Blocks, Duplicate or Relates.', 'Blocks')),
            'direction' => Field::select('This issue', ['outward' => 'does it to the other (e.g. blocks)', 'inward' => 'has it done to it (e.g. is blocked by)'], 'Which way the link reads.', 'outward'),
            'other_issue' => Field::required(Field::text('Other issue', 'The key of the issue it is linked to.', 'APP-456')),
            'comment' => Field::advanced(Field::textarea('Comment', 'Added with the link.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $issue = $this->issueKey($config);
        $other = $this->issueKey($config, 'other_issue', 'The other issue');
        $inward = ($config['direction'] ?? 'outward') === 'inward';

        $this->request($run, $config, 'POST', '/issueLink', [], array_filter([
            'type' => ['name' => $this->requiredString($config, 'link_type', 'The link type')],
            'inwardIssue' => ['key' => $inward ? $issue : $other],
            'outwardIssue' => ['key' => $inward ? $other : $issue],
            'comment' => filled($config['comment'] ?? null) ? ['body' => JiraAdf::fromMarkdown((string) $config['comment'])] : null,
        ], fn (mixed $value): bool => $value !== null));

        return ['created' => true, 'issue' => $issue, 'other_issue' => $other, 'link_type' => (string) $config['link_type']];
    }
}
