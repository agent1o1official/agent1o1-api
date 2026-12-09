<?php

namespace Agent1o1\Toolbox\Integrations\Klaviyo;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Remove Profile from List', 'Takes a profile off a list.', ActionEffect::Write)]
class KlaviyoRemoveProfileFromListNode extends AbstractKlaviyoNode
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

        $this->klaviyo($run, $config, 'DELETE', "/lists/{$list}/relationships/profiles/", ['data' => $this->profileRefs($profile)]);

        return ['removed' => true, 'list_id' => $list, 'profile_id' => $profile];
    }
}
