<?php

namespace Agent1o1\Toolbox\Integrations\Klaviyo;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use Illuminate\Support\Carbon;

#[Node('List Profiles', 'Lists profiles, newest first, optionally created since a time. As a trigger it starts the flow for each new profile.', ActionEffect::Read)]
#[Trigger('Klaviyo: New profile', 'Starts the flow when a profile is created in Klaviyo. Checks every few minutes.', itemsPath: 'profiles', newestFirst: true)]
class KlaviyoListProfilesNode extends AbstractKlaviyoNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    protected function configFields(): array
    {
        return [
            'created_after' => Field::advanced(Field::datetime('Created after')),
            'filter' => Field::advanced(Field::text('Klaviyo filter', 'Your own filter, e.g. equals(properties.plan,"pro"). Combined with the date above.')),
            'limit' => Field::integer('Max results', null, 50, 1, 10000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $filters = array_values(array_filter([
            filled($config['created_after'] ?? null) ? 'greater-than(created,'.Carbon::parse((string) $config['created_after'])->utc()->format('Y-m-d\\TH:i:s\\Z').')' : null,
            filled($config['filter'] ?? null) ? trim((string) $config['filter']) : null,
        ]));

        [$profiles] = $this->listAll($run, $config, '/profiles', [
            'filter' => $filters === [] ? null : (count($filters) === 1 ? $filters[0] : 'and('.implode(',', $filters).')'),
            'sort' => '-created',
            'additional-fields[profile]' => 'subscriptions',
        ], $this->limit($config, 50, 10000));

        return ['profiles' => array_map($this->shapeProfile(...), $profiles), 'count' => count($profiles)];
    }

    private const int TRIGGER_WINDOW_MINUTES = 360;

    /**
     * Those created in the look-back window.
     */
    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'created_after' => now()->subMinutes(self::TRIGGER_WINDOW_MINUTES)->toIso8601String(), 'limit' => 1000];
    }
}
