<?php

namespace Agent1o1\Toolbox\Integrations\Resend;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

#[Node('Send Broadcast', 'Sends a broadcast to its audience, now or at a set time.', ActionEffect::External)]
class ResendSendBroadcastNode extends AbstractResendNode
{
    protected function configFields(): array
    {
        return [
            'broadcast_id' => Field::required(Field::text('Broadcast id', 'The id Create Broadcast returned.')),
            'scheduled_at' => Field::advanced(Field::datetime('Send at', 'Leave empty to send now.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->pathPart($config, 'broadcast_id', 'The broadcast id');
        $at = null;

        if (filled($config['scheduled_at'] ?? null)) {
            $when = Carbon::parse((string) $config['scheduled_at'])->utc();

            if ($when->lte(now())) {
                throw new InvalidArgumentException('"Send at" must be in the future.');
            }

            $at = $when->toIso8601String();
        }

        $this->resend($run, $config, 'POST', "/broadcasts/{$id}/send", $at === null ? [] : ['scheduled_at' => $at]);

        return ['sent' => true, 'broadcast_id' => trim((string) $config['broadcast_id']), 'scheduled_at' => $at];
    }
}
