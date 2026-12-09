<?php

namespace Agent1o1\Toolbox\Integrations\Klaviyo;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Subscribe Profile', 'Subscribes a person to marketing email (and optionally text) on a list, creating the profile if needed. Only use it for people who agreed to hear from you. Klaviyo processes it in the background.', ActionEffect::External)]
class KlaviyoSubscribeProfileNode extends AbstractKlaviyoNode
{
    protected function configFields(): array
    {
        return [
            'list_id' => Field::required($this->listField()),
            'email' => Field::required(Field::text('Email', null, 'ada@example.com')),
            'phone' => Field::advanced(Field::text('Phone', 'International format. Needed to subscribe them to text messages.')),
            'sms' => Field::advanced(Field::boolean('Also subscribe to text messages', 'Only if they agreed to texts.')),
            'source' => Field::advanced(Field::text('Where they signed up', 'Recorded as the consent source.', 'Flows')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $list = $this->resourceId($config, 'list_id', 'The list');
        $email = $this->email($config);
        $attributes = $this->profileAttributes($config);
        $sms = filter_var($config['sms'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if ($sms && ! isset($attributes['phone_number'])) {
            throw new InvalidArgumentException('Subscribing to text messages needs a phone number.');
        }

        $this->klaviyo($run, $config, 'POST', '/profile-subscription-bulk-create-jobs/', ['data' => [
            'type' => 'profile-subscription-bulk-create-job',
            'attributes' => [
                'custom_source' => filled($config['source'] ?? null) ? (string) $config['source'] : 'Flows',
                'profiles' => ['data' => [[
                    'type' => 'profile',
                    'attributes' => [
                        'email' => $email,
                        ...(isset($attributes['phone_number']) ? ['phone_number' => $attributes['phone_number']] : []),
                        'subscriptions' => ['email' => ['marketing' => ['consent' => 'SUBSCRIBED']], ...($sms ? ['sms' => ['marketing' => ['consent' => 'SUBSCRIBED']]] : [])],
                    ],
                ]]],
            ],
            'relationships' => ['list' => ['data' => ['type' => 'list', 'id' => $list]]],
        ]]);

        return ['requested' => true, 'list_id' => $list, 'email' => $email, 'sms' => $sms];
    }
}
