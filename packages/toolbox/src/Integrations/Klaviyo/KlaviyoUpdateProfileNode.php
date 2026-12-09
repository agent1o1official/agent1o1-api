<?php

namespace Agent1o1\Toolbox\Integrations\Klaviyo;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Update Profile', 'Changes a profile. Only what is filled in changes.', ActionEffect::Write)]
class KlaviyoUpdateProfileNode extends AbstractKlaviyoNode
{
    protected function configFields(): array
    {
        return [
            'profile' => Field::required($this->profileField()),
            'email' => Field::text('New email'),
            ...$this->profileFields(),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->profileId($run, $config);
        $attributes = $this->profileAttributes($config);

        if ($attributes === []) {
            throw new InvalidArgumentException('Change at least one thing.');
        }

        return $this->shapeProfile((array) data_get((array) $this->klaviyo($run, $config, 'PATCH', "/profiles/{$id}", ['data' => ['type' => 'profile', 'id' => $id, 'attributes' => $attributes]]), 'data', []));
    }
}
