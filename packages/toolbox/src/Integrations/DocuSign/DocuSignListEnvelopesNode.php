<?php

namespace Agent1o1\Toolbox\Integrations\DocuSign;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Envelopes', 'Lists documents sent for signature, newest first, by status and date. As a trigger it starts the flow when one is signed.', ActionEffect::Read)]
#[Trigger('DocuSign: Document signed', 'Starts the flow when a document sent through DocuSign has been signed by everyone (or reaches the status you choose).', itemsPath: 'envelopes', newestFirst: true)]
class DocuSignListEnvelopesNode extends AbstractDocuSignNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    private const int TRIGGER_WINDOW_DAYS = 30;

    protected function configFields(): array
    {
        return [
            ...$this->accountFields(),
            'status' => Field::select('Status', ['any' => 'Any', 'completed' => 'Completed (all signed)', 'sent' => 'Sent', 'delivered' => 'Delivered', 'declined' => 'Declined', 'voided' => 'Voided', 'created' => 'Draft'], null, 'completed'),
            'since' => Field::datetime('Changed since', 'Leave empty for the last 30 days.'),
            'search' => Field::advanced(Field::text('Search', 'Words in the subject or a signer’s name or email.')),
            'limit' => Field::integer('Most envelopes', null, 25, 1, 100),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $status = (string) ($config['status'] ?? 'completed');
        $since = filled($config['since'] ?? null) ? $config['since'] : now()->subDays(self::TRIGGER_WINDOW_DAYS)->toIso8601String();

        $body = $this->docuSignClient($run, $config)->get($this->root($run, $config).'/envelopes', [
            'from_date' => $since,
            'status' => $status !== 'any' ? $status : null,
            'search_text' => filled($config['search'] ?? null) ? trim((string) $config['search']) : null,
            'count' => max(1, min(100, (int) ($config['limit'] ?? 25))),
            'order' => 'desc',
            'order_by' => 'last_modified',
            'include' => 'recipients',
        ]);

        $envelopes = array_map(fn (mixed $envelope): array => $this->shapeEnvelope((array) $envelope), (array) ($body['envelopes'] ?? []));

        return ['envelopes' => $envelopes, 'count' => count($envelopes)];
    }

    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'envelopes' => ['title' => 'Envelopes', 'description' => 'Each: envelope_id, status, subject, sent_at, completed_at and signers.'],
                'count' => ['title' => 'Count', 'description' => 'How many were returned.'],
            ],
        ];
    }

    public function triggerItemId(array $item): string
    {
        return (string) ($item['envelope_id'] ?? '');
    }

    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'since' => now()->subDays(self::TRIGGER_WINDOW_DAYS)->toIso8601String(), 'limit' => 100];
    }
}
