<?php

namespace Agent1o1\Toolbox\Integrations\Calendly;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Current User', 'Gets the connected person’s name, email, timezone and personal booking page.', ActionEffect::Read)]
class CalendlyGetCurrentUserNode extends AbstractCalendlyNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $me = $this->me($run, $config);

        return ['name' => $me['name'], 'email' => $me['email'], 'timezone' => $me['timezone'], 'booking_page' => $me['scheduling_url']];
    }

    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'name' => ['title' => 'Name', 'description' => 'Their name.'],
                'email' => ['title' => 'Email', 'description' => 'Their email.'],
                'timezone' => ['title' => 'Timezone', 'description' => 'Their timezone.'],
                'booking_page' => ['title' => 'Booking page', 'description' => 'Their personal booking page.'],
            ],
        ];
    }
}
