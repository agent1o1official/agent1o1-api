<?php

namespace Agent1o1\Toolbox\Integrations\Telegram;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Stop Poll', 'Closes a poll the bot sent and returns the final votes.', ActionEffect::Write)]
class TelegramStopPollNode extends AbstractTelegramNode
{
    public function configSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['chat_id', 'message_id'],
            'properties' => [
                ...$this->credentialFields(),
                ...$this->chatField(),
                'message_id' => Field::integer('Poll message id', 'The id of the message the poll was sent in.'),
            ],
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $chat = $this->chat($config);
        $poll = (array) $this->call($run, $config, 'stopPoll', ['chat_id' => $chat, 'message_id' => $this->requiredInt($config, 'message_id', 'The poll message id')]);

        return [
            'poll_id' => $poll['id'] ?? null,
            'question' => $poll['question'] ?? null,
            'total_voters' => $poll['total_voter_count'] ?? null,
            'is_closed' => $poll['is_closed'] ?? true,
            'options' => array_map(fn (array $option): array => ['text' => $option['text'] ?? null, 'votes' => $option['voter_count'] ?? 0], array_filter((array) ($poll['options'] ?? []), 'is_array')),
        ];
    }
}
