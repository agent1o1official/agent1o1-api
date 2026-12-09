<?php

namespace Agent1o1\Toolbox\Integrations\GoogleDrive;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Updated Files', 'Lists files that were edited lately, most recently changed first.', ActionEffect::Read)]
#[Trigger('Google Drive: File updated', 'Starts the flow when a file is edited.', itemsPath: 'files', newestFirst: true)]
class GoogleDriveListUpdatedFilesNode extends AbstractGoogleDriveNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    /**
     * A file edited this soon after it was made is the creation itself (an
     * editor's first save), not a change to it.
     */
    private const int CREATION_GRACE_SECONDS = 30;

    /**
     * How far back a poll looks for changes since it last ran.
     */
    private const int TRIGGER_WINDOW_MINUTES = 360;

    protected function configFields(): array
    {
        return [
            ...$this->fileFilterFields(),
            'changed_within_minutes' => Field::integer('Changed within (minutes)', 'Only files edited this recently.', 60, 1, 43200),
            'page_size' => Field::integer('Max results', null, 25, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->listFiles(
            $run,
            $config,
            'modifiedTime desc',
            now()->subMinutes((int) ($config['changed_within_minutes'] ?? 60))->toRfc3339String(),
        );
    }

    /**
     * Files edited after they were made, not the act of making them.
     */
    public function triggerItems(array $output, array $config): array
    {
        return array_values(array_filter(
            (array) ($output['files'] ?? []),
            fn (mixed $file): bool => is_array($file) && $this->secondsEdited($file) > self::CREATION_GRACE_SECONDS,
        ));
    }

    /**
     * A file is a new item each time it is edited: its id and last change.
     */
    public function triggerItemId(array $item): string
    {
        return isset($item['id']) ? $item['id'].':'.($item['modifiedTime'] ?? '') : '';
    }

    /**
     * Read the changes since the poll last ran, and a wide page for a busy Drive.
     */
    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'changed_within_minutes' => self::TRIGGER_WINDOW_MINUTES, 'page_size' => 100];
    }
}
