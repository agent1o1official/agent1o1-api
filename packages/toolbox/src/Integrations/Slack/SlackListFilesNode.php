<?php

namespace Agent1o1\Toolbox\Integrations\Slack;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Files', 'Lists files shared in Slack, newest first.', ActionEffect::Read)]
#[Trigger('Slack: New file', 'Starts the flow when a file is shared in Slack.', itemsPath: 'files', pollMinutes: 10, newestFirst: true)]
class SlackListFilesNode extends AbstractSlackNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    protected function configFields(): array
    {
        return [
            'channel' => Field::dynamic('Channel', 'slack.channels', 'Only files shared in this channel. Leave empty for the whole workspace.', 'C0123456789'),
            'types' => Field::select('File types', [
                'all' => 'All files',
                'images' => 'Images',
                'pdfs' => 'PDFs',
                'docs' => 'Documents',
                'spaces' => 'Posts',
                'snippets' => 'Snippets',
                'zips' => 'Zip files',
            ], null, 'all'),
            'shared_within_hours' => Field::integer('Shared within (hours)', 'Only files shared this recently.', 24, 1, 8760),
            'count' => Field::integer('Max results', null, 50, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $channel = trim((string) ($config['channel'] ?? ''));
        $types = (string) ($config['types'] ?? 'all');

        return $this->get($run, 'files.list', $config, array_filter([
            'channel' => $channel !== '' ? $channel : null,
            'types' => $types !== 'all' ? $types : null,
            'ts_from' => now()->subHours((int) ($config['shared_within_hours'] ?? 24))->getTimestamp(),
            'count' => $config['count'] ?? 50,
        ], fn ($value) => $value !== null));
    }

    /**
     * Read a wider page than the node's default, so a burst between two polls
     * isn't cut off.
     */
    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'count' => max((int) ($config['count'] ?? 0), 100), 'shared_within_hours' => 24];
    }
}
