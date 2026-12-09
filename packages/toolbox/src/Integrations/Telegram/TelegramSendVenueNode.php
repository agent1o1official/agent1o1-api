<?php

namespace Agent1o1\Toolbox\Integrations\Telegram;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Send Venue', 'Sends a place on the map with a name and address.', ActionEffect::External)]
class TelegramSendVenueNode extends AbstractTelegramNode
{
    public function configSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['chat_id', 'latitude', 'longitude', 'title', 'address'],
            'properties' => [
                ...$this->credentialFields(),
                ...$this->chatField(),
                'latitude' => Field::text('Latitude', null, '51.5007'),
                'longitude' => Field::text('Longitude', null, '-0.1246'),
                'title' => Field::text('Name', null, 'Big Ben'),
                'address' => Field::text('Address', null, 'Westminster, London'),
                ...$this->sendFields(formatting: false, buttons: true),
            ],
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $chat = $this->chat($config);
        $latitude = $config['latitude'] ?? null;
        $longitude = $config['longitude'] ?? null;

        if (! is_numeric($latitude) || abs((float) $latitude) > 90 || ! is_numeric($longitude) || abs((float) $longitude) > 180) {
            throw new InvalidArgumentException('Latitude must be between -90 and 90 and longitude between -180 and 180.');
        }

        return $this->shapeMessage((array) $this->call($run, $config, 'sendVenue', [
            'chat_id' => $chat,
            'latitude' => (float) $latitude,
            'longitude' => (float) $longitude,
            'title' => $this->requiredString($config, 'title', 'The name'),
            'address' => $this->requiredString($config, 'address', 'The address'),
            ...$this->sendOptions($config, formatting: false),
        ]));
    }
}
