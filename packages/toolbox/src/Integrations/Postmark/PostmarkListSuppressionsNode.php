<?php

namespace Agent1o1\Toolbox\Integrations\Postmark;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Suppressions', 'Lists the addresses Postmark will not send to in a stream, and why.', ActionEffect::Read)]
class PostmarkListSuppressionsNode extends AbstractPostmarkNode
{
    protected function configFields(): array
    {
        return [
            'stream' => $this->streamField(),
            'reason' => Field::advanced(Field::select('Reason', ['any' => 'Any', 'HardBounce' => 'Hard bounce', 'SpamComplaint' => 'Spam complaint', 'ManualSuppression' => 'Added by hand'], null, 'any')),
            'email' => Field::advanced(Field::text('Email address')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $reason = (string) ($config['reason'] ?? 'any');
        $found = (array) $this->postmark($run, $config, 'GET', '/message-streams/'.rawurlencode($this->stream($config)).'/suppressions/dump', query: ['SuppressionReason' => $reason === 'any' ? null : $reason, 'EmailAddress' => filled($config['email'] ?? null) ? trim((string) $config['email']) : null]);
        $suppressions = array_map(fn (array $row): array => ['email' => $row['EmailAddress'] ?? null, 'reason' => $row['SuppressionReason'] ?? null, 'origin' => $row['Origin'] ?? null, 'created_at' => $row['CreatedAt'] ?? null], array_values(array_filter((array) ($found['Suppressions'] ?? []), 'is_array')));

        return ['suppressions' => $suppressions, 'count' => count($suppressions)];
    }
}
