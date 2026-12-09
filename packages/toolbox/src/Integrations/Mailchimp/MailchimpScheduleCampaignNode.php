<?php

namespace Agent1o1\Toolbox\Integrations\Mailchimp;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

#[Node('Schedule Campaign', 'Schedules a draft campaign to go out at a time on a quarter hour (Mailchimp rounds to :00, :15, :30, :45).', ActionEffect::External)]
class MailchimpScheduleCampaignNode extends AbstractMailchimpNode
{
    protected function configFields(): array
    {
        return [
            'campaign_id' => Field::required($this->campaignField()),
            'send_at' => Field::required(Field::datetime('Send at', 'It must be in the future.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->campaignId($config);
        $at = Carbon::parse($this->requiredString($config, 'send_at', 'The send time'))->utc();

        if ($at->isPast()) {
            throw new InvalidArgumentException('The send time must be in the future.');
        }

        $this->mailchimp($run, $config, 'POST', "/campaigns/{$id}/actions/schedule", ['schedule_time' => $at->format('Y-m-d\TH:i:sP')]);

        return ['scheduled' => true, 'campaign_id' => $id, 'send_at' => $at->toIso8601String()];
    }
}
