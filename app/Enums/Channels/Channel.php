<?php

namespace App\Enums\Channels;

/**
 * Where a conversation with an agent happens. `Web` is the app itself and
 * `Api` the public agent API; the rest are channels an agent is deployed
 * to (`ChannelDeployment`). Stored on `agent_sessions.origin`.
 */
enum Channel: string
{
    case Web = 'web';
    case Api = 'api';
    case Slack = 'slack';
    case Email = 'email';
    case Teams = 'teams';
    case Hosted = 'hosted';
    case Mcp = 'mcp';
    case Sms = 'sms';
    case Whatsapp = 'whatsapp';
    case Discord = 'discord';
    case Telegram = 'telegram';

    public function label(): string
    {
        return match ($this) {
            self::Web => 'Web app',
            self::Api => 'API',
            self::Slack => 'Slack',
            self::Email => 'Email',
            self::Teams => 'Microsoft Teams',
            self::Hosted => 'Hosted page',
            self::Mcp => 'MCP',
            self::Sms => 'SMS',
            self::Whatsapp => 'WhatsApp',
            self::Discord => 'Discord',
            self::Telegram => 'Telegram',
        };
    }
}
