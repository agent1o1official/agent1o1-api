<?php

namespace Agent1o1\Toolbox\Integrations\Telegram;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;
use Illuminate\Support\Carbon;

#[Node('Get Webhook Status', 'Shows where Telegram sends the bot\'s updates, how many are waiting, and the last delivery error. Useful when a Telegram trigger is not firing.', ActionEffect::Read)]
class TelegramGetWebhookInfoNode extends AbstractTelegramNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $info = (array) $this->call($run, $config, 'getWebhookInfo');

        return [
            'url' => ($info['url'] ?? '') !== '' ? $info['url'] : null,
            'pending_update_count' => $info['pending_update_count'] ?? 0,
            'last_error_message' => $info['last_error_message'] ?? null,
            'last_error_at' => isset($info['last_error_date']) ? Carbon::createFromTimestampUTC((int) $info['last_error_date'])->toIso8601String() : null,
            'max_connections' => $info['max_connections'] ?? null,
            'allowed_updates' => $info['allowed_updates'] ?? [],
        ];
    }
}
