<?php

namespace Agent1o1\Toolbox\Integrations\Klaviyo;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Add Profile to List', 'Puts a profile on a list without changing their consent. To collect consent, use Subscribe.', ActionEffect::Write)]
class KlaviyoAddProfileToListNode extends AbstractKlaviyoNode
{
    protected function configFields(): array
    {
        return [
            'list_id' => Field::required($this->listField()),
            'profile' => Field::required($this->profileField()),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $list = $this->resourceId($config, 'list_id', 'The list');
        $profile = $this->profileId($run, $config);

        $this->klaviyo($run, $config, 'POST', "/lists/{$list}/relationships/profiles/", ['data' => $this->profileRefs($profile)]);

        return ['added' => true, 'list_id' => $list, 'profile_id' => $profile];
    }
}
