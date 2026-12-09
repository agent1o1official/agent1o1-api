<?php

namespace Agent1o1\Toolbox\Integrations\Telegram;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;

#[Node('Poll Answered', 'Starts a flow when someone votes in a non-anonymous poll the bot sent. Needs instant delivery.', ActionEffect::Read)]
#[Trigger('Telegram: Poll answered', 'Starts the flow when someone votes in a poll the bot sent.')]
class TelegramNewPollAnswerNode extends AbstractTelegramTriggerNode
{
    public function kind(): string
    {
        return 'poll_answer';
    }

    protected function filterFields(): array
    {
        return [
            'poll_id' => Field::text('Only this poll', 'The poll\'s id, from the Send Poll step. Leave empty for every poll.'),
        ];
    }

    protected function wants(array $item, array $config): bool
    {
        $poll = trim((string) ($config['poll_id'] ?? ''));

        return ($item['kind'] ?? null) === $this->kind() && ($poll === '' || (string) ($item['poll_id'] ?? '') === $poll);
    }
}
