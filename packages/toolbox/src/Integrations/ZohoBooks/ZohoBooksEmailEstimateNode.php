<?php

namespace Agent1o1\Toolbox\Integrations\ZohoBooks;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Email Estimate', 'Emails an estimate to the customer, or to the addresses given.', ActionEffect::External)]
class ZohoBooksEmailEstimateNode extends AbstractZohoBooksNode
{
    protected function configFields(): array
    {
        return [
            'estimate_id' => Field::required(Field::text('Estimate id', 'An id from a previous step (a long number).')),
            'to' => Field::advanced(Field::emails('Send to', 'Empty uses the customer contacts.')),
            'subject' => Field::advanced(Field::text('Subject')),
            'body' => Field::advanced(Field::textarea('Message')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->numericId($config, 'estimate_id', 'The estimate');
        $to = array_values(array_filter(array_map(fn (mixed $address): string => $this->email(['email' => $address]), is_array($config['to'] ?? null) ? $config['to'] : preg_split('/[\s,;]+/', (string) ($config['to'] ?? ''), -1, PREG_SPLIT_NO_EMPTY))));

        $this->books($run, $config, 'POST', "/estimates/{$id}/email", [], array_filter([
            'to_mail_ids' => $to ?: null,
            'subject' => filled($config['subject'] ?? null) ? (string) $config['subject'] : null,
            'body' => filled($config['body'] ?? null) ? (string) $config['body'] : null,
        ], fn (mixed $value): bool => $value !== null));

        return ['sent' => true, 'id' => $id, 'to' => $to];
    }
}
