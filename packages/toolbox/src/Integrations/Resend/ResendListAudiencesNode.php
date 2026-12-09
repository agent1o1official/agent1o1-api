<?php

namespace Agent1o1\Toolbox\Integrations\Resend;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Audiences', 'Lists the audiences (groups of contacts).', ActionEffect::Read)]
class ResendListAudiencesNode extends AbstractResendNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $found = (array) $this->resend($run, $config, 'GET', '/audiences');
        $audiences = array_map(fn (array $audience): array => ['id' => $audience['id'] ?? null, 'name' => $audience['name'] ?? null, 'created_at' => $audience['created_at'] ?? null], array_values(array_filter((array) ($found['data'] ?? []), 'is_array')));

        return ['audiences' => $audiences, 'count' => count($audiences)];
    }
}
