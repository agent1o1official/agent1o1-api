<?php

namespace Agent1o1\Toolbox\Integrations\Klaviyo;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Profile', 'Gets a profile by email or id, with their properties and marketing consent.', ActionEffect::Read)]
class KlaviyoGetProfileNode extends AbstractKlaviyoNode
{
    protected function configFields(): array
    {
        return [
            'profile' => Field::required($this->profileField()),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->profileId($run, $config);

        return $this->shapeProfile((array) data_get((array) $this->klaviyo($run, $config, 'GET', "/profiles/{$id}", query: ['additional-fields[profile]' => 'subscriptions']), 'data', []));
    }
}
