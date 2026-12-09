<?php

namespace Agent1o1\Toolbox\Integrations\Klaviyo;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Unsubscribe Profile', 'Removes marketing email consent from a person on a list. Klaviyo processes it in the background.', ActionEffect::Write)]
class KlaviyoUnsubscribeProfileNode extends AbstractKlaviyoNode
{
    protected function configFields(): array
    {
        return [
            'list_id' => Field::required($this->listField()),
            'email' => Field::required(Field::text('Email', null, 'ada@example.com')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $list = $this->resourceId($config, 'list_id', 'The list');
        $email = $this->email($config);

        $this->klaviyo($run, $config, 'POST', '/profile-subscription-bulk-delete-jobs/', ['data' => [
            'type' => 'profile-subscription-bulk-delete-job',
            'attributes' => ['profiles' => ['data' => [['type' => 'profile', 'attributes' => ['email' => $email]]]]],
            'relationships' => ['list' => ['data' => ['type' => 'list', 'id' => $list]]],
        ]]);

        return ['requested' => true, 'list_id' => $list, 'email' => $email];
    }
}
