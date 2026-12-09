<?php

namespace Agent1o1\Toolbox\Integrations\Discord;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Slash Commands', 'Lists the bot\'s slash commands, everywhere or in one server.', ActionEffect::Read)]
class DiscordListCommandsNode extends AbstractDiscordNode
{
    protected function configFields(): array
    {
        return [
            'guild' => Field::advanced($this->guildField('Only this server\'s commands. Leave empty for the global ones.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $application = $this->applicationId($run, $config);
        $guild = $this->id($config, 'guild', 'The server', required: false);
        $commands = array_values(array_filter((array) $this->discord($run, $config, 'GET', $guild === null ? "/applications/{$application}/commands" : "/applications/{$application}/guilds/{$guild}/commands"), 'is_array'));

        return ['commands' => array_map(fn (array $command): array => ['id' => $command['id'] ?? null, 'name' => $command['name'] ?? null, 'description' => $command['description'] ?? null, 'option_count' => count((array) ($command['options'] ?? []))], $commands), 'count' => count($commands)];
    }
}
