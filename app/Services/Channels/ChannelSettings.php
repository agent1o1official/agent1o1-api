<?php

namespace App\Services\Channels;

use Agent1o1\Agents\Enums\Channel;
use App\Enums\Channels\ChannelBadge;
use App\Enums\Channels\ChannelStatus;
use App\Models\Channels\ChannelBetaWorkspace;
use App\Models\Channels\ChannelSetting;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * The super admin's switches for each agent channel, over the platform's
 * defaults. A channel with no row in `channel_settings` is enabled, open to
 * every plan, with the config's limits; one that isn't built yet (SMS, MCP)
 * is disabled and stays closed whatever its row says. A row says:
 *
 * - `status`: enabled, beta (only its beta workspaces), maintenance (works,
 *   with a warning), coming soon (shown, locked) or disabled (hidden).
 *   Deployments on a channel that doesn't take messages are paused, never
 *   deleted: they answer again once it is back.
 * - `allowed_plan_ids`: the plans it is on (null: every plan).
 * - `badge`, `tagline`, `planned` and the messages: how the app shows it.
 * - `limits`: platform-wide limits over the config's (`LIMITS`).
 *
 * Asked on the path of every channel message, so rows and beta lists are
 * cached and the cache is dropped whenever one changes. If the tables can't
 * be read (a deploy that hasn't migrated yet) every channel stays enabled.
 */
class ChannelSettings
{
    public const string CACHE_KEY = 'channel-settings';

    private const int CACHE_TTL_SECONDS = 300;

    /**
     * The limits a super admin may set, by channel (`*`: every channel),
     * with the config key each one falls back to (null: no limit).
     *
     * @var array<string, array<string, string|null>>
     */
    public const array LIMITS = [
        '*' => ['default_monthly_credits' => null],
        'hosted' => ['daily_message_limit' => 'channels.hosted.daily_message_limit'],
    ];

    /**
     * This instance's copy of the cache, so one request asks the cache once.
     *
     * @var array{settings: array<string, array<string, mixed>>, beta: array<string, list<string>>}|null
     */
    private ?array $loaded = null;

    /**
     * The channel's switches: its row, or an unsaved default when it has none.
     */
    public function for(Channel $channel): ChannelSetting
    {
        $raw = $this->load()['settings'][$channel->value] ?? null;

        if ($raw === null) {
            return new ChannelSetting(['channel' => $channel, 'status' => $channel->isBuilt() ? ChannelStatus::Enabled : ChannelStatus::Disabled]);
        }

        $setting = (new ChannelSetting)->setRawAttributes($raw, true);
        $setting->exists = true;

        return $setting;
    }

    /**
     * Every external channel's switches, in the order the app lists them:
     * `sort_order` first, then the enum's order.
     *
     * @return array<string, ChannelSetting> by channel value
     */
    public function all(): array
    {
        $settings = [];

        foreach (Channel::external() as $position => $channel) {
            $settings[$channel->value] = [$this->for($channel), $position];
        }

        uasort($settings, fn (array $a, array $b): int => [$a[0]->sort_order ?? 1000, $a[1]] <=> [$b[0]->sort_order ?? 1000, $b[1]]);

        return array_map(fn (array $pair): ChannelSetting => $pair[0], $settings);
    }

    /**
     * The channel's status. A channel that isn't built (`Channel::isBuilt()`)
     * never takes messages: a stored status that would is read as disabled.
     */
    public function status(Channel $channel): ChannelStatus
    {
        $status = $this->for($channel)->status ?? ChannelStatus::Enabled;

        if (! $channel->isBuilt() && $status->acceptsMessages()) {
            return ChannelStatus::Disabled;
        }

        return $status;
    }

    /**
     * The badge shown on the channel right now, if any: a set one until it
     * runs out, else "Beta" while the channel is in beta.
     */
    public function badge(Channel $channel): ?ChannelBadge
    {
        $setting = $this->for($channel);

        if ($setting->badge !== null && ($setting->badge_until === null || $setting->badge_until->isFuture())) {
            return $setting->badge;
        }

        return $this->status($channel) === ChannelStatus::Beta ? ChannelBadge::Beta : null;
    }

    /**
     * The workspaces let into the channel while it is in beta.
     *
     * @return list<string>
     */
    public function betaWorkspaceIds(Channel $channel): array
    {
        return $this->load()['beta'][$channel->value] ?? [];
    }

    public function isBetaWorkspace(Channel $channel, string $workspaceId): bool
    {
        return in_array($workspaceId, $this->betaWorkspaceIds($channel), true);
    }

    /**
     * The plans the channel is on, or null for every plan.
     *
     * @return list<string>|null
     */
    public function allowedPlanIds(Channel $channel): ?array
    {
        $ids = $this->for($channel)->allowed_plan_ids;

        return is_array($ids) && $ids !== [] ? array_values(array_map('strval', $ids)) : null;
    }

    /**
     * A platform-wide limit on the channel: the super admin's, else the
     * config's, else `$default`.
     */
    public function limit(Channel $channel, string $key, ?int $default = null): ?int
    {
        $stored = $this->for($channel)->limits[$key] ?? null;

        if (is_numeric($stored)) {
            return (int) $stored;
        }

        $configKey = self::LIMITS[$channel->value][$key] ?? self::LIMITS['*'][$key] ?? null;
        $configured = $configKey !== null ? config($configKey) : null;

        return is_numeric($configured) ? (int) $configured : $default;
    }

    /**
     * The limit keys a super admin may set on the channel.
     *
     * @return list<string>
     */
    public function limitKeys(Channel $channel): array
    {
        return array_keys([...self::LIMITS['*'], ...(self::LIMITS[$channel->value] ?? [])]);
    }

    /**
     * What people read about the channel while it is in the status: the
     * super admin's words, else a plain default.
     */
    public function message(Channel $channel, ?ChannelStatus $status = null): ?string
    {
        $setting = $this->for($channel);
        $label = $channel->label();

        return match ($status ?? $this->status($channel)) {
            ChannelStatus::Maintenance => $setting->maintenance_message ?? "{$label} is having trouble right now, so replies may be slow.",
            ChannelStatus::ComingSoon, ChannelStatus::Beta => $setting->coming_soon_message ?? "{$label} isn't available yet.",
            ChannelStatus::Disabled => $setting->disabled_message ?? "{$label} is paused for now. Your setup is kept and answers again once it is back.",
            ChannelStatus::Enabled => null,
        };
    }

    /**
     * The channels whose deployments answer no one (coming soon, disabled),
     * and the ones in beta, for narrowing deployment queries in SQL.
     *
     * @return array{closed: list<string>, beta: array<string, list<string>>}
     */
    public function receivingRules(): array
    {
        $closed = [];
        $beta = [];

        foreach (Channel::external() as $channel) {
            $status = $this->status($channel);

            if (! $status->acceptsMessages()) {
                $closed[] = $channel->value;
            } elseif ($status === ChannelStatus::Beta) {
                $beta[$channel->value] = $this->betaWorkspaceIds($channel);
            }
        }

        return ['closed' => $closed, 'beta' => $beta];
    }

    public function forget(): void
    {
        $this->loaded = null;
        Cache::forget(self::CACHE_KEY);
    }

    /**
     * @return array{settings: array<string, array<string, mixed>>, beta: array<string, list<string>>}
     */
    private function load(): array
    {
        if ($this->loaded !== null) {
            return $this->loaded;
        }

        try {
            return $this->loaded = Cache::remember(self::CACHE_KEY, self::CACHE_TTL_SECONDS, fn (): array => [
                'settings' => ChannelSetting::query()->get()
                    ->mapWithKeys(fn (ChannelSetting $setting): array => [$setting->getRawOriginal('channel') => $setting->getAttributes()])
                    ->all(),
                'beta' => ChannelBetaWorkspace::query()->get(['channel', 'workspace_id'])
                    ->groupBy(fn (ChannelBetaWorkspace $row): string => $row->getRawOriginal('channel'))
                    ->map(fn ($rows): array => $rows->pluck('workspace_id')->map(fn (mixed $id): string => (string) $id)->values()->all())
                    ->all(),
            ]);
        } catch (Throwable $e) {
            report($e);

            return ['settings' => [], 'beta' => []];
        }
    }
}
