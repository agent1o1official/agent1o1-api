<?php

namespace Agent1o1\Toolbox\Integrations\Klaviyo;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Add or Update Profile', 'Creates a profile, or updates the one with that email (or phone, or external id). Safe to run twice. Does not subscribe them to marketing: use Subscribe for that.', ActionEffect::External)]
class KlaviyoUpsertProfileNode extends AbstractKlaviyoNode
{
    protected function configFields(): array
    {
        return [
            'email' => Field::required(Field::text('Email', null, 'ada@example.com')),
            ...$this->profileFields(),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $this->email($config);
        $attributes = $this->profileAttributes($config);
        $result = (array) $this->klaviyo($run, $config, 'POST', '/profile-import/', ['data' => ['type' => 'profile', 'attributes' => $attributes]]);

        return $this->shapeProfile((array) ($result['data'] ?? []));
    }
}
