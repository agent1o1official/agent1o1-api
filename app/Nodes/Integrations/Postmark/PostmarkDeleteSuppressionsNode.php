<?php

namespace App\Nodes\Integrations\Postmark;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Remove Suppressions', 'Lets Postmark send to these addresses again in a stream. A spam complaint can\'t be lifted this way.', ActionEffect::Destructive)]
class PostmarkDeleteSuppressionsNode extends AbstractPostmarkNode
{
    protected function configFields(): array
    {
        return [
            'emails' => Field::required(Field::emails('Emails', 'Up to 50 addresses.')),
            'stream' => $this->streamField(),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $emails = $this->suppressionList($config);
        $found = (array) $this->postmark($run, $config, 'POST', '/message-streams/'.rawurlencode($this->stream($config)).'/suppressions/delete', ['Suppressions' => array_map(fn (string $email): array => ['EmailAddress' => $email], $emails)]);

        return $this->suppressionResult($found, 'removed');
    }
}
