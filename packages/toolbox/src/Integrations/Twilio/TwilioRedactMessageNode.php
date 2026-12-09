<?php

namespace Agent1o1\Toolbox\Integrations\Twilio;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Redact Message', 'Blanks the text of a message in Twilio\'s records and keeps the record itself (for privacy requests).', ActionEffect::Destructive)]
class TwilioRedactMessageNode extends AbstractTwilioNode
{
    protected function configFields(): array
    {
        return [
            'message_sid' => Field::required(Field::text('Message SID', 'It starts with SM or MM.', 'SM...')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $sid = trim((string) ($config['message_sid'] ?? ''));

        if (preg_match('/^(SM|MM)[0-9a-f]{32}$/i', $sid) !== 1) {
            throw new InvalidArgumentException('The message SID starts with SM or MM and has 34 characters.');
        }

        return $this->shapeMessage((array) $this->twilio($run, $config, 'POST', "/Messages/{$sid}.json", ['Body' => '']));
    }
}
