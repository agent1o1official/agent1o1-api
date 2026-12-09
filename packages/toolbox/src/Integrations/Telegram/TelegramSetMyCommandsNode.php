<?php

namespace Agent1o1\Toolbox\Integrations\Telegram;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Set Bot Commands', 'Sets the command menu people see when they type / to the bot.', ActionEffect::Write)]
class TelegramSetMyCommandsNode extends AbstractTelegramNode
{
    protected function configFields(): array
    {
        return [
            'commands' => Field::required(Field::json('Commands', 'A list such as [{"command": "start", "description": "Say hello"}]. Up to 100.', 'array')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $commands = array_values(array_filter((array) ($this->decoded($config['commands'] ?? null) ?? []), 'is_array'));

        if ($commands === [] || count($commands) > 100) {
            throw new InvalidArgumentException('Give between 1 and 100 commands.');
        }

        $commands = array_map(function (array $command): array {
            $name = strtolower(ltrim(trim((string) ($command['command'] ?? '')), '/'));
            $description = trim((string) ($command['description'] ?? ''));

            if (preg_match('/^[a-z0-9_]{1,32}$/', $name) !== 1 || $description === '' || mb_strlen($description) > 256) {
                throw new InvalidArgumentException("The command \"{$name}\" needs a name of 1 to 32 letters, digits or underscores and a description of up to 256 characters.");
            }

            return ['command' => $name, 'description' => $description];
        }, $commands);

        $this->call($run, $config, 'setMyCommands', ['commands' => $commands]);

        return ['set' => true, 'commands' => $commands, 'count' => count($commands)];
    }
}
