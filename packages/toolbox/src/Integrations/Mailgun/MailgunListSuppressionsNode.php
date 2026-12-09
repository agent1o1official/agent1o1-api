<?php

namespace Agent1o1\Toolbox\Integrations\Mailgun;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Suppressions', 'Lists the addresses Mailgun will not send to: bounces, unsubscribes or spam complaints.', ActionEffect::Read)]
class MailgunListSuppressionsNode extends AbstractMailgunNode
{
    protected function configFields(): array
    {
        return [
            'kind' => Field::select('List', ['bounces' => 'Bounces', 'unsubscribes' => 'Unsubscribes', 'complaints' => 'Spam complaints'], null, 'bounces'),
            'limit' => Field::integer('Max results', null, 100, 1, 10000),
            'domain' => Field::advanced(Field::text('Domain', 'Another domain of the account. Empty uses the connection\'s.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $domain = $this->domain($run, $config);
        $kind = in_array($config['kind'] ?? 'bounces', ['bounces', 'unsubscribes', 'complaints'], true) ? ($config['kind'] ?? 'bounces') : 'bounces';
        $rows = $this->listAll($run, $config, "/v3/{$domain}/{$kind}", [], $this->limit($config, 100, 10000), 1000);

        return ['kind' => $kind, 'suppressions' => array_map(fn (array $row): array => ['email' => $row['address'] ?? null, 'code' => $row['code'] ?? null, 'reason' => $row['error'] ?? null, 'tags' => $row['tags'] ?? null, 'created_at' => $row['created_at'] ?? null], $rows), 'count' => count($rows)];
    }
}
