<?php

namespace App\Nodes\Integrations\Twilio;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Get Call', 'Gets a call by its SID: its status, length and price.', ActionEffect::Read)]
class TwilioGetCallNode extends AbstractTwilioNode
{
    protected function configFields(): array
    {
        return [
            'call_sid' => Field::required(Field::text('Call SID', 'It starts with CA.', 'CA...')),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        return $this->shapeCall((array) $this->twilio($run, $config, 'GET', '/Calls/'.$this->sid($config, 'call_sid', 'Call SID', 'CA').'.json'));
    }
}
