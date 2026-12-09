<?php

namespace Agent1o1\Toolbox\Integrations\DropboxSign;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Signature Requests', 'Lists documents sent for signature, newest first. As a trigger it starts the flow for each document that is fully signed.', ActionEffect::Read)]
#[Trigger('Dropbox Sign: Document signed', 'Starts the flow when a document sent through Dropbox Sign has been signed by everyone.', itemsPath: 'requests', newestFirst: true)]
class DropboxSignListRequestsNode extends AbstractDropboxSignNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    protected function configFields(): array
    {
        return [
            'which' => Field::select('Show', ['complete' => 'Fully signed', 'pending' => 'Waiting for signatures', 'all' => 'Everything'], null, 'complete'),
            'search' => Field::advanced(Field::text('Search', 'Dropbox Sign search words, e.g. subject:contract or to:ada@example.com.')),
            'limit' => Field::integer('Most requests', null, 25, 1, 100),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $query = trim(match ($config['which'] ?? 'complete') {
            'complete' => 'complete:true',
            'pending' => 'complete:false',
            default => '',
        }.' '.trim((string) ($config['search'] ?? '')));

        $body = $this->dropboxSignClient($run, $config)->get('/signature_request/list', [
            'page_size' => max(1, min(100, (int) ($config['limit'] ?? 25))),
            'query' => $query !== '' ? $query : null,
        ]);

        $requests = array_map(fn (mixed $request): array => $this->shapeRequest((array) $request), (array) ($body['signature_requests'] ?? []));

        return ['requests' => $requests, 'count' => count($requests)];
    }

    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'requests' => ['title' => 'Requests', 'description' => 'Each: signature_request_id, status, title, subject, created_at and signers.'],
                'count' => ['title' => 'Count', 'description' => 'How many were returned.'],
            ],
        ];
    }

    public function triggerItemId(array $item): string
    {
        return (string) ($item['signature_request_id'] ?? '');
    }

    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'limit' => 100];
    }
}
