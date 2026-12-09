<?php

namespace Agent1o1\Toolbox\Integrations\Telegram;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Send Location', 'Sends a point on the map.', ActionEffect::External)]
class TelegramSendLocationNode extends AbstractTelegramNode
{
    public function configSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['chat_id', 'latitude', 'longitude'],
            'properties' => [
                ...$this->credentialFields(),
                ...$this->chatField(),
                'latitude' => Field::text('Latitude', null, '51.5007'),
                'longitude' => Field::text('Longitude', null, '-0.1246'),
                ...$this->sendFields(formatting: false, buttons: true),
            ],
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $chat = $this->chat($config);
        [$latitude, $longitude] = $this->coordinates($config);

        return $this->shapeMessage((array) $this->call($run, $config, 'sendLocation', ['chat_id' => $chat, 'latitude' => $latitude, 'longitude' => $longitude, ...$this->sendOptions($config, formatting: false)]));
    }

    /**
     * @param  array<string, mixed>  $config
     * @return array{0: float, 1: float}
     */
    protected function coordinates(array $config): array
    {
        $latitude = $config['latitude'] ?? null;
        $longitude = $config['longitude'] ?? null;

        if (! is_numeric($latitude) || abs((float) $latitude) > 90 || ! is_numeric($longitude) || abs((float) $longitude) > 180) {
            throw new InvalidArgumentException('Latitude must be between -90 and 90 and longitude between -180 and 180.');
        }

        return [(float) $latitude, (float) $longitude];
    }
}
