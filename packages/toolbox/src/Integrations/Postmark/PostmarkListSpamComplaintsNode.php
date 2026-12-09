<?php

namespace Agent1o1\Toolbox\Integrations\Postmark;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Spam Complaints', 'Lists the people who marked your email as spam, newest first. As a trigger it starts the flow for each new complaint.', ActionEffect::Read)]
#[Trigger('Postmark: Spam complaint', 'Starts the flow when someone marks your email as spam. Instant, with a check every few minutes.', itemsPath: 'complaints', newestFirst: true)]
class PostmarkListSpamComplaintsNode extends AbstractPostmarkNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    protected function configFields(): array
    {
        return [
            'since' => Field::advanced(Field::datetime('Complained after')),
            'stream' => $this->streamField(),
            'limit' => Field::integer('Max results', null, 50, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $bounces = $this->listAll($run, $config, '/bounces', 'Bounces', [
            'type' => 'SpamComplaint',
            'fromdate' => $this->moment($config, 'since'),
            'messagestream' => filled($config['stream'] ?? null) ? trim((string) $config['stream']) : null,
        ], $this->limit($config, 50));

        return ['complaints' => array_map($this->shapeBounce(...), $bounces), 'count' => count($bounces)];
    }

    private const int TRIGGER_WINDOW_MINUTES = 360;

    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'since' => now()->subMinutes(self::TRIGGER_WINDOW_MINUTES)->toIso8601String(), 'limit' => 500];
    }
}
