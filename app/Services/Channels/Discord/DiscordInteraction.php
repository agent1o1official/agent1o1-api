<?php

namespace App\Services\Channels\Discord;

/**
 * A Discord interaction payload, read: who, where, and the command's
 * options (flattened through a subcommand, if there is one).
 */
final readonly class DiscordInteraction
{
    public const int PING = 1;

    public const int COMMAND = 2;

    public const int COMPONENT = 3;

    public const int AUTOCOMPLETE = 4;

    /**
     * Discord's thread channel types: announcement, public and private threads.
     */
    private const array THREAD_TYPES = [10, 11, 12];

    /**
     * @param  array<string, mixed>  $payload
     */
    public function __construct(public array $payload) {}

    public function type(): int
    {
        return (int) ($this->payload['type'] ?? 0);
    }

    public function id(): string
    {
        return (string) ($this->payload['id'] ?? '');
    }

    public function token(): string
    {
        return (string) ($this->payload['token'] ?? '');
    }

    public function guildId(): string
    {
        return (string) ($this->payload['guild_id'] ?? '');
    }

    public function channelId(): string
    {
        return (string) ($this->payload['channel_id'] ?? $this->payload['channel']['id'] ?? '');
    }

    public function inThread(): bool
    {
        return in_array($this->payload['channel']['type'] ?? null, self::THREAD_TYPES, true);
    }

    public function parentChannelId(): ?string
    {
        $parent = $this->payload['channel']['parent_id'] ?? null;

        return $parent === null ? null : (string) $parent;
    }

    public function channelName(): ?string
    {
        return isset($this->payload['channel']['name']) ? (string) $this->payload['channel']['name'] : null;
    }

    public function userId(): string
    {
        return (string) ($this->payload['member']['user']['id'] ?? $this->payload['user']['id'] ?? '');
    }

    public function userName(): ?string
    {
        $user = $this->payload['member']['user'] ?? $this->payload['user'] ?? [];

        return $user['global_name'] ?? $user['username'] ?? null;
    }

    public function commandName(): string
    {
        return (string) ($this->payload['data']['name'] ?? '');
    }

    /**
     * The subcommand used (`/agents use`), if any.
     */
    public function subcommand(): ?string
    {
        $first = $this->payload['data']['options'][0] ?? null;

        return is_array($first) && ($first['type'] ?? null) === 1 ? (string) $first['name'] : null;
    }

    public function option(string $name): mixed
    {
        return $this->options()[$name] ?? null;
    }

    /**
     * The option being typed in, for autocomplete.
     *
     * @return array{name: string, value: string}|null
     */
    public function focusedOption(): ?array
    {
        foreach ($this->rawOptions() as $option) {
            if (($option['focused'] ?? false) === true) {
                return ['name' => (string) $option['name'], 'value' => (string) ($option['value'] ?? '')];
            }
        }

        return null;
    }

    /**
     * The file attached to an `attachment` option, from the interaction's
     * resolved data.
     *
     * @return array{url: string, filename: string, content_type: string|null, size: int|null}|null
     */
    public function attachment(string $name): ?array
    {
        $id = $this->option($name);
        $attachment = $id === null ? null : ($this->payload['data']['resolved']['attachments'][(string) $id] ?? null);

        if (! is_array($attachment) || ! is_string($attachment['url'] ?? null)) {
            return null;
        }

        return [
            'url' => $attachment['url'],
            'filename' => (string) ($attachment['filename'] ?? 'file'),
            'content_type' => $attachment['content_type'] ?? null,
            'size' => isset($attachment['size']) ? (int) $attachment['size'] : null,
        ];
    }

    public function customId(): string
    {
        return (string) ($this->payload['data']['custom_id'] ?? '');
    }

    public function messageContent(): string
    {
        return (string) ($this->payload['message']['content'] ?? '');
    }

    /**
     * @return array<string, mixed>
     */
    private function options(): array
    {
        return collect($this->rawOptions())->mapWithKeys(fn (array $option): array => [(string) $option['name'] => $option['value'] ?? null])->all();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function rawOptions(): array
    {
        $options = $this->payload['data']['options'] ?? [];

        if ($this->subcommand() !== null) {
            $options = $options[0]['options'] ?? [];
        }

        return array_values(array_filter((array) $options, 'is_array'));
    }
}
