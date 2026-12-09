<?php

namespace Agent1o1\Toolbox\Integrations\Resend;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

#[Node('Reschedule Email', 'Moves the send time of a scheduled email.', ActionEffect::Write)]
class ResendRescheduleEmailNode extends AbstractResendNode
{
    protected function configFields(): array
    {
        return [
            'email_id' => Field::required(Field::text('Email id')),
            'scheduled_at' => Field::required(Field::datetime('New send time', 'In the future, within 30 days.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->pathPart($config, 'email_id', 'The email id');
        $at = Carbon::parse($this->requiredString($config, 'scheduled_at', 'The new send time'))->utc();

        if ($at->lte(now()) || $at->gt(now()->addDays(30))) {
            throw new InvalidArgumentException('The new send time must be in the future, within 30 days.');
        }

        $this->resend($run, $config, 'PATCH', "/emails/{$id}", ['scheduled_at' => $at->toIso8601String()]);

        return ['rescheduled' => true, 'id' => trim((string) $config['email_id']), 'scheduled_at' => $at->toIso8601String()];
    }
}
