<?php

namespace Agent1o1\Toolbox\Integrations\Twilio;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Send SMS', 'Sends a text message (or an MMS with pictures, in the US and Canada) from a Twilio number or Messaging Service.', ActionEffect::External)]
class TwilioSendSmsNode extends AbstractTwilioNode
{
    protected function configFields(): array
    {
        return [
            ...$this->senderFields(),
            'to' => Field::required(Field::text('To', 'The number to text, in international format.', '+14155550199')),
            'body' => Field::textarea('Message', 'Up to 1600 characters. Needed unless you attach media.'),
            'media_urls' => Field::advanced(Field::list('Media (MMS)', 'Links to pictures or files to send with it, up to 10.', 'https://example.com/photo.jpg')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $to = $this->phone($config['to'] ?? null, 'To');
        [$from, $service] = $this->sender($config);
        $media = $this->mediaUrls($config);
        $text = (string) ($config['body'] ?? '');

        if (trim($text) === '' && $media === []) {
            throw new InvalidArgumentException('The message needs some text or media.');
        }

        if (mb_strlen($text) > 1600) {
            throw new InvalidArgumentException('The message is over Twilio\'s limit of 1600 characters.');
        }

        return $this->shapeMessage((array) $this->twilio($run, $config, 'POST', '/Messages.json', ['To' => $to, 'From' => $from, 'MessagingServiceSid' => $service, 'Body' => $text !== '' ? $text : null, 'MediaUrl' => $media ?: null]));
    }
}
