<?php

namespace Agent1o1\Toolbox\Integrations\Postmark;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Suppress Addresses', 'Stops Postmark sending to these addresses in a stream.', ActionEffect::External)]
class PostmarkAddSuppressionsNode extends AbstractPostmarkNode
{
    protected function configFields(): array
    {
        return [
            'emails' => Field::required(Field::emails('Emails', 'Up to 50 addresses.')),
            'stream' => $this->streamField(),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $emails = $this->suppressionList($config);
        $found = (array) $this->postmark($run, $config, 'POST', '/message-streams/'.rawurlencode($this->stream($config)).'/suppressions', ['Suppressions' => array_map(fn (string $email): array => ['EmailAddress' => $email], $emails)]);

        return $this->suppressionResult($found, 'suppressed');
    }
}
