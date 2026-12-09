<?php

namespace Agent1o1\Toolbox\Integrations\HubSpot;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Contact', 'Reads a contact by id, or by email address.', ActionEffect::Read)]
class HubSpotGetContactNode extends AbstractHubSpotNode
{
    protected function configFields(): array
    {
        return [
            'record_id' => Field::required(Field::text('Contact', 'The id (a number) or the email address.')),
            'read_properties' => Field::advanced(Field::list('More properties to read', 'One property name per row.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $value = trim((string) ($config['record_id'] ?? ''));
        $byEmail = str_contains($value, '@');
        $id = $byEmail ? rawurlencode($this->requiredString($config, 'record_id', 'The contact')) : $this->numericId($config, 'record_id', 'The contact');
        $response = $this->hubspotResponse($run, $config, 'GET', "/crm/v3/objects/contacts/{$id}", ['properties' => implode(',', $this->readProperties($config, 'contacts')), 'idProperty' => $byEmail ? 'email' : null]);

        if ($response->status() === 404) {
            return ['found' => false, 'id' => $byEmail ? null : $id];
        }

        $this->assertOk($response);

        return [...$this->shapeRecord((array) $response->json()), 'found' => true];
    }
}
