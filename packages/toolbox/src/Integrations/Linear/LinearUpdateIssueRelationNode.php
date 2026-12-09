<?php

namespace Agent1o1\Toolbox\Integrations\Linear;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Update Issue Relation', 'Changes the kind of a relation between two issues, or which issues it joins.', ActionEffect::Write)]
class LinearUpdateIssueRelationNode extends AbstractLinearNode
{
    protected function configFields(): array
    {
        return [
            'relation_id' => Field::required(Field::text('Relation id', 'The "id" of a relation from List Issue Relations.')),
            'type' => Field::select('Relation', ['blocks' => 'Blocks', 'related' => 'Is related to', 'duplicate' => 'Is a duplicate of'], 'The new kind. Leave empty to keep it.'),
            'issue' => Field::text('Issue', 'The issue the relation starts from, e.g. ENG-123. Leave empty to keep it.'),
            'related_issue' => Field::text('Other issue', 'The issue it points to. Leave empty to keep it.'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $input = array_filter([
            'type' => filled($config['type'] ?? null) ? (string) $config['type'] : null,
            'issueId' => filled($config['issue'] ?? null) ? $this->issueId($run, $config, $config['issue']) : null,
            'relatedIssueId' => filled($config['related_issue'] ?? null) ? $this->issueId($run, $config, $config['related_issue'], 'The other issue') : null,
        ], fn (mixed $value): bool => $value !== null);

        if ($input === []) {
            throw new InvalidArgumentException('Fill in at least one field to change.');
        }

        $data = $this->graphql($run, $config, 'mutation($id: String!, $input: IssueRelationUpdateInput!) { issueRelationUpdate(id: $id, input: $input) { success issueRelation { id type issue { identifier } relatedIssue { identifier } } } }', ['id' => $this->requiredString($config, 'relation_id', 'The relation id'), 'input' => $input]);
        $this->assertSucceeded($data, 'issueRelationUpdate', 'update the relation');

        return [
            'id' => data_get($data, 'issueRelationUpdate.issueRelation.id'),
            'type' => data_get($data, 'issueRelationUpdate.issueRelation.type'),
            'issue_identifier' => data_get($data, 'issueRelationUpdate.issueRelation.issue.identifier'),
            'related_issue_identifier' => data_get($data, 'issueRelationUpdate.issueRelation.relatedIssue.identifier'),
        ];
    }
}
