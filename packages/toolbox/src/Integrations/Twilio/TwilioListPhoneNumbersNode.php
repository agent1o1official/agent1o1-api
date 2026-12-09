<?php

namespace Agent1o1\Toolbox\Integrations\Twilio;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Phone Numbers', 'Lists the phone numbers of the account, with what each can do and where it sends messages.', ActionEffect::Read)]
class TwilioListPhoneNumbersNode extends AbstractTwilioNode
{
    protected function configFields(): array
    {
        return [
            'limit' => Field::integer('Max results', null, 50, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $numbers = $this->listAll($run, $config, '/IncomingPhoneNumbers.json', 'incoming_phone_numbers', [], $this->limit($config, 50));

        return ['numbers' => array_map(fn (array $number): array => [
            'sid' => $number['sid'] ?? null,
            'phone_number' => $number['phone_number'] ?? null,
            'friendly_name' => $number['friendly_name'] ?? null,
            'can_sms' => data_get($number, 'capabilities.sms', false),
            'can_mms' => data_get($number, 'capabilities.mms', false),
            'can_voice' => data_get($number, 'capabilities.voice', false),
            'sms_url' => ($number['sms_url'] ?? '') !== '' ? $number['sms_url'] : null,
            'voice_url' => ($number['voice_url'] ?? '') !== '' ? $number['voice_url'] : null,
            'date_created' => $this->date($number['date_created'] ?? null),
        ], $numbers), 'count' => count($numbers)];
    }
}
