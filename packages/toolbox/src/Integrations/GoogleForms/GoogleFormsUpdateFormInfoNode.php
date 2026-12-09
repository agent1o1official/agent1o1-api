<?php

namespace Agent1o1\Toolbox\Integrations\GoogleForms;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Update Form Info', 'Changes a form\'s title or description. Only what is filled in changes.', ActionEffect::Write)]
class GoogleFormsUpdateFormInfoNode extends AbstractGoogleFormsNode
{
    protected function configFields(): array
    {
        return [
            'form_id' => Field::required($this->formField()),
            'title' => Field::text('Title', 'Leave empty to keep it.'),
            'description' => Field::textarea('Description', 'Leave empty to keep it.'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $info = [];

        foreach (['title', 'description'] as $key) {
            if (trim((string) ($config[$key] ?? '')) !== '') {
                $info[$key] = trim((string) $config[$key]);
            }
        }

        if ($info === []) {
            throw new InvalidArgumentException('Change at least the title or the description.');
        }

        $this->googleFormsClient($run, $config)->post($this->formPath($config).':batchUpdate', ['requests' => [
            ['updateFormInfo' => ['info' => $info, 'updateMask' => implode(',', array_keys($info))]],
        ]]);

        return ['updated' => true, 'form_id' => (string) $config['form_id'], ...$info];
    }
}
