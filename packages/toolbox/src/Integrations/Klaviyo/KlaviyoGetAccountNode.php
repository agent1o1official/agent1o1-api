<?php

namespace Agent1o1\Toolbox\Integrations\Klaviyo;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Account', 'Gets the Klaviyo account: its name, timezone, currency and public key.', ActionEffect::Read)]
class KlaviyoGetAccountNode extends AbstractKlaviyoNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $account = (array) data_get((array) $this->klaviyo($run, $config, 'GET', '/accounts/'), 'data.0', []);

        return [
            'id' => $account['id'] ?? null,
            'organization' => data_get($account, 'attributes.contact_information.organization_name'),
            'timezone' => data_get($account, 'attributes.timezone'),
            'currency' => data_get($account, 'attributes.preferred_currency'),
            'public_api_key' => data_get($account, 'attributes.public_api_key'),
            'default_sender_email' => data_get($account, 'attributes.contact_information.default_sender_email'),
        ];
    }
}
