<?php

namespace Agent1o1\Toolbox\Integrations\GoogleDrive;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Files', 'Lists files in Google Drive matching a query.', ActionEffect::Read)]
#[Trigger('Google Drive: New file', 'Starts the flow when a new file matching the search appears.', itemsPath: 'files', newestFirst: true)]
class GoogleDriveListFilesNode extends AbstractGoogleDriveNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    protected function configFields(): array
    {
        return [
            ...$this->fileFilterFields(),
            'page_size' => Field::integer('Max results', null, 10, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->listFiles($run, $config, 'createdTime desc');
    }

    /**
     * Read a wider page than the node's default, so a burst between two polls
     * isn't cut off.
     */
    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'page_size' => max((int) ($config['page_size'] ?? 0), 100)];
    }
}
