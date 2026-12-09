<?php

namespace Agent1o1\Toolbox\Integrations\Postmark;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Bounces', 'Lists the bounces, newest first, by type or time. As a trigger it starts the flow for each new bounce.', ActionEffect::Read)]
#[Trigger('Postmark: Email bounced', 'Starts the flow when an email you sent bounces (pick the type, or any). Instant, with a check every few minutes.', itemsPath: 'bounces', newestFirst: true)]
class PostmarkListBouncesNode extends AbstractPostmarkNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    protected function configFields(): array
    {
        return [
            'type' => Field::advanced(Field::select('Type', ['any' => 'Any', 'HardBounce' => 'Hard bounce', 'SoftBounce' => 'Soft bounce', 'Transient' => 'Transient', 'SpamNotification' => 'Spam notification', 'Blocked' => 'Blocked', 'DnsError' => 'DNS error', 'ManuallyDeactivated' => 'Manually deactivated'], null, 'any')),
            'email' => Field::advanced(Field::text('Email address')),
            'since' => Field::advanced(Field::datetime('Bounced after')),
            'stream' => $this->streamField(),
            'limit' => Field::integer('Max results', null, 50, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $type = (string) ($config['type'] ?? 'any');

        $bounces = $this->listAll($run, $config, '/bounces', 'Bounces', [
            'type' => $type === 'any' ? null : $type,
            'emailFilter' => filled($config['email'] ?? null) ? trim((string) $config['email']) : null,
            'fromdate' => $this->moment($config, 'since'),
            'messagestream' => filled($config['stream'] ?? null) ? trim((string) $config['stream']) : null,
        ], $this->limit($config, 50));

        return ['bounces' => array_map($this->shapeBounce(...), $bounces), 'count' => count($bounces)];
    }

    private const int TRIGGER_WINDOW_MINUTES = 360;

    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'since' => now()->subMinutes(self::TRIGGER_WINDOW_MINUTES)->toIso8601String(), 'limit' => 500];
    }
}
