<?php

namespace Agent1o1\Toolbox\Integrations\Resend;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Contact', 'Reads a contact by email or id. Says whether they exist.', ActionEffect::Read)]
class ResendGetContactNode extends AbstractResendNode
{
    protected function configFields(): array
    {
        return [
            'audience_id' => Field::required($this->audienceField()),
            'contact' => Field::required(Field::text('Contact', 'Their email address or Resend id.', 'ada@example.com')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $response = $this->resendClient($run, $config)->send('GET', '/audiences/'.$this->pathPart($config, 'audience_id', 'The audience').'/contacts/'.$this->pathPart($config, 'contact', 'The contact'));

        if ($response->status() === 404) {
            return ['found' => false, 'contact' => trim((string) $config['contact'])];
        }

        $this->assertOk($response);

        return [...$this->shapeContact((array) $response->json()), 'found' => true];
    }
}
