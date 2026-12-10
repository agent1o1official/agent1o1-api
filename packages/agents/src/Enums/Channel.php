<?php

namespace Agent1o1\Agents\Enums;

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

    /**
     * The channels an agent is deployed to outside the app: every case but
     * `Web` and `Api`. Only these can be managed from the super admin.
     *
     * @return list<self>
     */
    public static function external(): array
    {
        return array_values(array_filter(self::cases(), fn (self $channel): bool => $channel->isExternal()));
    }

    public function isExternal(): bool
    {
        return $this !== self::Web && $this !== self::Api;
    }

    /**
     * Whether agents can actually be reached on the channel. SMS and MCP are
     * named but not built yet, so they stay closed whatever a super admin
     * sets: they can't be enabled, put in beta or in maintenance.
     */
    public function isBuilt(): bool
    {
        return $this !== self::Sms && $this !== self::Mcp;
    }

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
