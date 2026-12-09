<?php

namespace Agent1o1\Toolbox\Integrations\Telegram;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get File', 'Looks up a file a person sent the bot (from a trigger\'s file_id) and, if asked, gives a link to download it.', ActionEffect::Read)]
class TelegramGetFileNode extends AbstractTelegramNode
{
    protected function configFields(): array
    {
        return [
            'file_id' => Field::required(Field::text('File id', 'The file_id from a message trigger. Files over 20 MB can\'t be downloaded by bots.')),
            'include_download_url' => Field::boolean('Include a download link', 'The link has the bot\'s token in it, so use it in a following step and don\'t share or store it.'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $file = (array) $this->call($run, $config, 'getFile', ['file_id' => $this->requiredString($config, 'file_id', 'The file id')]);
        $path = $file['file_path'] ?? null;

        return [
            'file_id' => $file['file_id'] ?? null,
            'file_unique_id' => $file['file_unique_id'] ?? null,
            'file_size' => $file['file_size'] ?? null,
            'file_path' => $path,
            'download_url' => $path !== null && filter_var($config['include_download_url'] ?? false, FILTER_VALIDATE_BOOLEAN)
                ? 'https://api.telegram.org/file/bot'.$this->resolveAccessToken($run, $config).'/'.$path
                : null,
        ];
    }
}
