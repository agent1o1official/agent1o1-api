<?php

namespace Agent1o1\Toolbox\Integrations\Pipedrive;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Mark Deal Won or Lost', 'Closes a deal as won or lost (with a reason), or opens it again.', ActionEffect::Write)]
class PipedriveMarkDealNode extends AbstractPipedriveNode
{
    protected function configFields(): array
    {
        return [
            'record_id' => Field::required(Field::text('Deal id', 'The id from a previous step (a number).')),
            'status' => Field::required(Field::select('Mark as', ['won' => 'Won', 'lost' => 'Lost', 'open' => 'Open again'], null, 'won')),
            'lost_reason' => Field::advanced(Field::text('Reason lost')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->numericId($config, 'record_id', 'The deal');
        $status = (string) ($config['status'] ?? 'won');

        if (! in_array($status, ['won', 'lost', 'open'], true)) {
            throw new InvalidArgumentException("\"{$status}\" is not a deal status.");
        }

        $deal = (array) ($this->pipedrive($run, $config, 'PUT', "/deals/{$id}", [], ['status' => $status, 'lost_reason' => $status === 'lost' && filled($config['lost_reason'] ?? null) ? trim((string) $config['lost_reason']) : null])['data'] ?? []);

        return ['id' => $deal['id'] ?? $id, 'status' => $deal['status'] ?? $status, 'won_time' => $deal['won_time'] ?? null, 'lost_time' => $deal['lost_time'] ?? null];
    }
}
