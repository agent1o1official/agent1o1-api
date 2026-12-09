<?php

namespace Agent1o1\Toolbox\Integrations\Salesforce;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Task', 'Creates a task.', ActionEffect::External)]
class SalesforceCreateTaskNode extends AbstractSalesforceNode
{
    protected function configFields(): array
    {
        return [
            'subject' => Field::required(Field::text('Subject', null, 'Call Ada about the quote')),
            'status' => Field::advanced(Field::text('Status', 'e.g. Not Started, Completed.')),
            'priority' => Field::advanced(Field::text('Priority', 'e.g. Normal, High.')),
            'due_date' => Field::advanced(Field::text('Due date', 'A day, like 2026-03-31.')),
            'who_id' => Field::advanced(Field::text('About person (lead or contact id)')),
            'what_id' => Field::advanced(Field::text('About record (account or opportunity id)')),
            'description' => Field::advanced(Field::textarea('Description')),
            'owner_id' => $this->ownerField('Assigned to'),
            'fields' => $this->extraFieldsField(),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $fields = $this->writeFields($config, ['subject' => 'Subject', 'status' => 'Status', 'priority' => 'Priority', 'due_date' => 'ActivityDate', 'who_id' => 'WhoId', 'what_id' => 'WhatId', 'description' => 'Description', 'owner_id' => 'OwnerId']);
        $created = $this->salesforce($run, $config, 'POST', '/sobjects/Task', [], $fields);

        return ['id' => $created['id'] ?? null, 'object' => 'Task', 'success' => (bool) ($created['success'] ?? false)];
    }
}
