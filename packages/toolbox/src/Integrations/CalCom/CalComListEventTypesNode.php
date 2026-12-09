<?php

namespace Agent1o1\Toolbox\Integrations\CalCom;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Event Types', 'Lists the kinds of meeting people can book with you, with their numbers and lengths.', ActionEffect::Read)]
class CalComListEventTypesNode extends AbstractCalComNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $body = $this->calComClient($run, $config)->request('GET', '/event-types', headers: $this->version(self::EVENT_TYPES_VERSION));

        $types = array_map(fn (mixed $type): array => [
            'event_type_id' => $type['id'] ?? null,
            'title' => $type['title'] ?? null,
            'slug' => $type['slug'] ?? null,
            'duration' => $type['lengthInMinutes'] ?? $type['length'] ?? null,
            'description' => $type['description'] ?? null,
            'hidden' => (bool) ($type['hidden'] ?? false),
        ], (array) ($body['data'] ?? []));

        return ['event_types' => $types, 'count' => count($types)];
    }

    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'event_types' => ['title' => 'Meeting types', 'description' => 'Each: event_type_id, title, slug, duration, description and hidden.'],
                'count' => ['title' => 'Count', 'description' => 'How many were returned.'],
            ],
        ];
    }
}
