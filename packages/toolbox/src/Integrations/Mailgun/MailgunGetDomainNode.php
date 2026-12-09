<?php

namespace Agent1o1\Toolbox\Integrations\Mailgun;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Domain', 'Reads a sending domain with the DNS records it needs and whether each is valid.', ActionEffect::Read)]
class MailgunGetDomainNode extends AbstractMailgunNode
{
    protected function configFields(): array
    {
        return [
            'domain' => Field::advanced(Field::text('Domain', 'Another domain of the account. Empty uses the connection\'s.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $found = (array) $this->mailgun($run, $config, 'GET', '/v4/domains/'.$this->domain($run, $config));
        $domain = (array) ($found['domain'] ?? []);
        $records = fn (string $key): array => array_values(array_map(fn (array $record): array => ['type' => $record['record_type'] ?? null, 'name' => $record['name'] ?? null, 'value' => $record['value'] ?? null, 'valid' => $record['valid'] ?? null], array_filter((array) ($found[$key] ?? []), 'is_array')));

        return ['name' => $domain['name'] ?? null, 'state' => $domain['state'] ?? null, 'type' => $domain['type'] ?? null, 'created_at' => $domain['created_at'] ?? null, 'sending_records' => $records('sending_dns_records'), 'receiving_records' => $records('receiving_dns_records')];
    }
}
