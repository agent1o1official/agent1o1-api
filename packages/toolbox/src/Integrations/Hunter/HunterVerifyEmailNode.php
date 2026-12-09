<?php

namespace Agent1o1\Toolbox\Integrations\Hunter;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Verify Email', 'Checks whether an email address is real and deliverable before you send to it, and flags disposable and catch-all addresses.', ActionEffect::Read)]
class HunterVerifyEmailNode extends AbstractHunterNode
{
    protected function configFields(): array
    {
        return [
            'email' => Field::required(Field::text('Email address', 'Use {{templates}} to take it from an earlier step.', 'ada@example.com')),
        ];
    }

    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'status' => ['title' => 'Status', 'description' => 'valid, invalid, accept_all, webmail, disposable or unknown.'],
                'deliverable' => ['title' => 'Deliverable', 'description' => 'True only when Hunter says it will be delivered.'],
                'result' => ['title' => 'Branch', 'description' => 'deliverable, risky or undeliverable, so an edge can follow it.'],
                'score' => ['title' => 'Score', 'description' => 'From 0 to 100.'],
                'disposable' => ['title' => 'Disposable', 'description' => 'True for throwaway addresses.'],
                'webmail' => ['title' => 'Webmail', 'description' => 'True for a free mailbox such as Gmail.'],
                'accept_all' => ['title' => 'Catch-all', 'description' => 'True when the domain accepts any address, so it cannot be confirmed.'],
            ],
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $email = strtolower(trim((string) ($config['email'] ?? '')));

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('“'.$email.'” is not an email address.');
        }

        $data = $this->data($this->hunterClient($run, $config)->get('/email-verifier', ['email' => $email]));
        $result = (string) ($data['result'] ?? '');
        $result = in_array($result, ['deliverable', 'undeliverable', 'risky'], true) ? $result : 'risky';

        return [
            'status' => $data['status'] ?? 'unknown',
            'deliverable' => $result === 'deliverable',
            'result' => $result,
            'score' => $this->percent($data['score'] ?? null),
            'disposable' => (bool) ($data['disposable'] ?? false),
            'webmail' => (bool) ($data['webmail'] ?? false),
            'accept_all' => (bool) ($data['accept_all'] ?? false),
        ];
    }
}
