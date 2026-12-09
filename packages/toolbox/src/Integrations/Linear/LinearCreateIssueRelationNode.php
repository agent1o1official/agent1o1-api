<?php

namespace Agent1o1\Toolbox\Integrations\Linear;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Create Issue Relation', 'Links two issues: one blocks the other, they are related, or one duplicates the other.', ActionEffect::Write)]
class LinearCreateIssueRelationNode extends AbstractLinearNode
{
    protected function configFields(): array
    {
        return [
            'issue' => Field::required(Field::text('Issue', 'The identifier, e.g. ENG-123.', 'ENG-123')),
            'type' => Field::required(Field::select('Relation', ['blocks' => 'Blocks', 'blocked_by' => 'Is blocked by', 'related' => 'Is related to', 'duplicate' => 'Is a duplicate of'], default: 'blocks')),
            'related_issue' => Field::required(Field::text('Other issue', 'The identifier of the issue it is linked to.', 'ENG-456')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $issueId = $this->issueId($run, $config, $config['issue'] ?? null);
        $relatedId = $this->issueId($run, $config, $config['related_issue'] ?? null, 'The other issue');
        $type = (string) ($config['type'] ?? 'blocks');

        if (! in_array($type, ['blocks', 'blocked_by', 'related', 'duplicate'], true)) {
            throw new InvalidArgumentException("\"{$type}\" is not a relation Linear has.");
        }

        // Linear stores "blocked by" as the other issue blocking this one.
        [$from, $to, $stored] = $type === 'blocked_by' ? [$relatedId, $issueId, 'blocks'] : [$issueId, $relatedId, $type];

        $data = $this->graphql($run, $config, 'mutation($input: IssueRelationCreateInput!) { issueRelationCreate(input: $input) { success issueRelation { id type issue { identifier } relatedIssue { identifier } } } }', ['input' => ['issueId' => $from, 'relatedIssueId' => $to, 'type' => $stored]]);
        $this->assertSucceeded($data, 'issueRelationCreate', 'create the relation');

        return [
            'id' => data_get($data, 'issueRelationCreate.issueRelation.id'),
            'type' => data_get($data, 'issueRelationCreate.issueRelation.type'),
            'issue_identifier' => data_get($data, 'issueRelationCreate.issueRelation.issue.identifier'),
            'related_issue_identifier' => data_get($data, 'issueRelationCreate.issueRelation.relatedIssue.identifier'),
        ];
    }
}
