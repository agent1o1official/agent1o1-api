<?php

namespace App\Nodes\Integrations\Twilio;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Delete Recording', 'Deletes a call recording. This can\'t be undone.', ActionEffect::Destructive)]
class TwilioDeleteRecordingNode extends AbstractTwilioNode
{
    protected function configFields(): array
    {
        return [
            'recording_sid' => Field::required(Field::text('Recording SID', 'It starts with RE.', 'RE...')),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $sid = $this->sid($config, 'recording_sid', 'Recording SID', 'RE');

        $this->twilio($run, $config, 'DELETE', "/Recordings/{$sid}.json");

        return ['deleted' => true, 'recording_sid' => $sid];
    }
}
