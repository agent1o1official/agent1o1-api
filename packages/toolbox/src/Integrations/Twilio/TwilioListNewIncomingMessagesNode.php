<?php

namespace Agent1o1\Toolbox\Integrations\Twilio;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

/**
 * "Message received". Reads the account's received messages every minute; for
 * a text to one of the account's own numbers it is also instant (the number's
 * incoming-message URL, see `TwilioSource`). WhatsApp messages are read on the
 * timer only: a WhatsApp sender's webhook is set in the Twilio Console, not
 * through the API.
 */
#[Node('List Received Messages', 'Lists the texts or WhatsApp messages the account received, newest first. As a trigger it starts the flow for each new message: instantly for a text to one of your numbers, within a minute otherwise.', ActionEffect::Read)]
#[Trigger('Twilio: Message received', 'Starts the flow when a text or WhatsApp message arrives. Instant for a text to a number you pick.', itemsPath: 'messages', pollMinutes: 1, newestFirst: true)]
class TwilioListNewIncomingMessagesNode extends TwilioListMessagesNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    /**
     * Pictures and files on a message are fetched for the first ones only.
     */
    private const int MAX_MEDIA = 10;

    protected function configFields(): array
    {
        return [
            'to' => Field::dynamic('Received on', 'twilio.numbers', 'Only messages to this number. Leave empty for every number (those are read on a timer). For WhatsApp, your WhatsApp number.', '+14155550123'),
            'channel' => Field::select('Kind', ['sms' => 'Texts (SMS and MMS)', 'whatsapp' => 'WhatsApp', 'any' => 'Both'], null, 'sms'),
            'limit' => Field::integer('Max results', null, 20, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $channel = (string) ($config['channel'] ?? 'sms');
        $to = trim((string) ($config['to'] ?? ''));

        // A WhatsApp number is addressed with its prefix.
        if ($to !== '' && $channel === 'whatsapp' && ! str_starts_with($to, 'whatsapp:')) {
            $to = 'whatsapp:'.$to;
        }

        $messages = $this->readMessages($run, [...$config, 'to' => $to, 'direction' => 'inbound', 'status' => 'any', 'from' => null]);
        $messages = array_values(array_filter(array_map($this->shapeMessage(...), $messages), fn (array $message): bool => $channel === 'any' || $channel === '' || $message['channel'] === $channel));

        return ['messages' => $messages, 'count' => count($messages)];
    }

    public function triggerItemId(array $item): string
    {
        return (string) ($item['sid'] ?? '');
    }

    /**
     * The pictures and files of a new message, which the list does not carry.
     */
    public function expandTriggerItem(RunContext $run, array $config, array $item): array
    {
        if (($item['num_media'] ?? 0) < 1 || ! isset($item['sid']) || isset($item['media_urls'])) {
            return $item;
        }

        [$account] = $this->account($run, $config);
        $media = (array) data_get((array) $this->twilio($run, $config, 'GET', "/Messages/{$item['sid']}/Media.json"), 'media_list', []);

        return [...$item, 'media_urls' => array_slice(array_values(array_map(
            fn (array $file): string => 'https://api.twilio.com'.preg_replace('/\.json$/', '', (string) ($file['uri'] ?? "/2010-04-01/Accounts/{$account}/Messages/{$item['sid']}/Media/{$file['sid']}.json")),
            array_filter($media, 'is_array'),
        )), 0, self::MAX_MEDIA), 'media_types' => array_slice(array_values(array_map(fn (array $file): ?string => $file['content_type'] ?? null, array_filter($media, 'is_array'))), 0, self::MAX_MEDIA)];
    }

    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'limit' => 100];
    }
}
