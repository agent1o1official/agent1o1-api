<?php

namespace Agent1o1\Toolbox\Integrations\Outlook;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Automatic Replies', 'Reads the out-of-office setting: whether it is on, its schedule and its messages.', ActionEffect::Read)]
class OutlookGetAutoReplyNode extends AbstractOutlookNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $setting = (array) ($this->get($run, '/me/mailboxSettings/automaticRepliesSetting', $config) ?: []);

        return ['status' => $setting['status'] ?? null, 'external_audience' => $setting['externalAudience'] ?? null, 'internal_message' => $setting['internalReplyMessage'] ?? null, 'external_message' => $setting['externalReplyMessage'] ?? null, 'starts_at' => data_get($setting, 'scheduledStartDateTime.dateTime'), 'ends_at' => data_get($setting, 'scheduledEndDateTime.dateTime')];
    }
}
