<?php

namespace Agent1o1\Toolbox\DataTransform;

use Agent1o1\Toolbox\Http\Safety\GuardedHttp;
use Agent1o1\Toolbox\Http\Safety\SsrfGuard;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Concerns\DescribedByAttributes;
use Agent1o1\Toolbox\Nodes\Contracts\DeclaresEffect;
use Agent1o1\Toolbox\Nodes\Contracts\HasIcon;
use Agent1o1\Toolbox\Nodes\Contracts\NodeContract;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Enums\NodeCategory;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

/**
 * Generic outbound HTTP request node ("Call API").
 */
#[Node('Call API', 'Makes a generic outbound HTTP request and returns the status, headers, and body.', category: NodeCategory::DataTransform)]
class CallApiNode implements DeclaresEffect, HasIcon, NodeContract
{
    use DescribedByAttributes;

    public function __construct(private readonly SsrfGuard $ssrfGuard = new SsrfGuard) {}

    public function icon(): string
    {
        return 'api';
    }

    /**
     * A GET only reads; any other method may change something on a server
     * outside the workspace, and DELETE removes it.
     */
    public function effect(array $config): ActionEffect
    {
        return match (strtoupper((string) ($config['method'] ?? 'GET'))) {
            'GET' => ActionEffect::Read,
            'DELETE' => ActionEffect::Destructive,
            default => ActionEffect::External,
        };
    }

    protected function configFields(): array
    {
        return [
            'method' => Field::required(Field::select('Method', ['GET' => 'GET', 'POST' => 'POST', 'PUT' => 'PUT', 'PATCH' => 'PATCH', 'DELETE' => 'DELETE'], default: 'GET')),
            'url' => Field::required([...Field::text('URL', null, 'https://api.example.com/v1/items'), 'format' => 'uri']),
            'headers' => Field::keyValue('Headers'),
            'body' => Field::json('Body', 'JSON request body (ignored for GET).'),
            'timeout_seconds' => Field::advanced(Field::integer('Timeout (seconds)', null, 30, 1, 120)),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $method = strtoupper((string) ($config['method'] ?? 'GET'));

        $response = (new GuardedHttp($this->ssrfGuard))->send(
            $method,
            $config['url'],
            $config['headers'] ?? [],
            $method === 'GET' ? null : ($config['body'] ?? []),
            timeoutSeconds: (int) ($config['timeout_seconds'] ?? 30),
        );

        return [
            'status' => $response->status(),
            'headers' => $response->headers(),
            'body' => $response->json() ?? $response->body(),
        ];
    }
}
