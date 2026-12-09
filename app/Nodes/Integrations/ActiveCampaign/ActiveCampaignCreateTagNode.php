<?php

namespace App\Nodes\Integrations\ActiveCampaign;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Create Tag', 'Creates a contact tag.', ActionEffect::Write)]
class ActiveCampaignCreateTagNode extends AbstractActiveCampaignNode
{
    protected function configFields(): array
    {
        return [
            'name' => Field::required(Field::text('Name', null, 'customer')),
            'description' => Field::advanced(Field::text('Description')),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $name = $this->requiredString($config, 'name', 'The name');
        $tag = (array) data_get((array) $this->ac($run, $config, 'POST', '/tags', ['tag' => ['tag' => $name, 'tagType' => 'contact', 'description' => (string) ($config['description'] ?? '')]]), 'tag', []);

        return ['id' => isset($tag['id']) ? (int) $tag['id'] : null, 'name' => $tag['tag'] ?? $name];
    }
}
