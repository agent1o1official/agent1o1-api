<?php

namespace App\Services\Channels\Hosted;

use Agent1o1\Agents\Enums\Channel;
use App\Enums\Billing\Feature;
use App\Models\Agents\Agent;
use App\Models\Channels\ChannelDeployment;
use App\Services\Channels\ChannelSettings;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * An agent's public chat page at `/a/<slug>`: its link, settings and who may
 * use it. A page is a `ChannelDeployment` on the `hosted` channel; its slug
 * is unique across all workspaces.
 *
 * Settings (all optional): `title`, `greeting`, `password_hash`,
 * `allow_actions` (visitors may set off actions, each still approved by the
 * team; otherwise the agent only reads), `daily_message_limit` and
 * `show_branding`.
 *
 * @phpstan-type PageSettings array{title?: string|null, greeting?: string|null, password_hash?: string|null, allow_actions?: bool, allow_attachments?: bool, daily_message_limit?: int|null, show_branding?: bool}
 */
class HostedPages
{
    public const string SLUG_PATTERN = '/^[a-z0-9](?:[a-z0-9-]{1,62}[a-z0-9])$/';

    public const string ACCESS_HEADER = 'X-Page-Access';

    public const string VISITOR_HEADER = 'X-Visitor-Token';

    /**
     * Words the app's own routes or the platform could want.
     */
    private const array RESERVED = ['admin', 'api', 'app', 'help', 'login', 'new', 'settings', 'signup', 'support'];

    public function url(string $slug): string
    {
        return config('app.frontend_url')."/a/{$slug}";
    }

    /**
     * The live page at `$slug`, or null when there is none (or it is off).
     */
    public function find(string $slug): ?ChannelDeployment
    {
        return ChannelDeployment::query()
            ->where('channel', Channel::Hosted)
            ->where('external_ref', Str::lower($slug))
            ->live()
            ->with(['agent', 'workspace'])
            ->first();
    }

    /**
     * Why `$slug` can't be a page's link, or null when it can.
     */
    public function problemWith(string $slug, ?string $exceptDeploymentId = null): ?string
    {
        if (preg_match(self::SLUG_PATTERN, $slug) !== 1 || str_contains($slug, '--')) {
            return 'Use 3 to 64 lowercase letters, numbers and single dashes.';
        }

        if (in_array($slug, self::RESERVED, true)) {
            return 'That link is reserved. Pick another.';
        }

        $taken = ChannelDeployment::query()
            ->where('channel', Channel::Hosted)
            ->where('external_ref', $slug)
            ->when($exceptDeploymentId !== null, fn ($query) => $query->whereKeyNot($exceptDeploymentId))
            ->exists();

        return $taken ? 'That link is already taken. Pick another.' : null;
    }

    /**
     * A free link for `$agent`, from its name.
     */
    public function suggest(Agent $agent): string
    {
        $base = trim(Str::limit(Str::slug($agent->name), 50, ''), '-');
        $base = strlen($base) >= 3 ? $base : "agent-{$base}";

        for ($n = 1; $n < 1000; $n++) {
            $candidate = $n === 1 ? $base : "{$base}-{$n}";

            if ($this->problemWith($candidate) === null) {
                return $candidate;
            }
        }

        return $base.'-'.Str::lower(Str::random(6));
    }

    /**
     * @param  array<string, mixed>  $changes  `password` sets (a string) or clears (null or "") the password
     * @return PageSettings
     */
    public function settings(array $current, array $changes): array
    {
        $settings = [...$current];

        foreach (['title', 'greeting'] as $text) {
            if (array_key_exists($text, $changes)) {
                $settings[$text] = filled($changes[$text]) ? trim((string) $changes[$text]) : null;
            }
        }

        foreach (['allow_actions', 'allow_attachments', 'show_branding'] as $flag) {
            if (array_key_exists($flag, $changes)) {
                $settings[$flag] = (bool) $changes[$flag];
            }
        }

        if (array_key_exists('daily_message_limit', $changes)) {
            $settings['daily_message_limit'] = $changes['daily_message_limit'] === null ? null : (int) $changes['daily_message_limit'];
        }

        if (array_key_exists('password', $changes)) {
            $settings['password_hash'] = filled($changes['password']) ? Hash::make((string) $changes['password']) : null;
        }

        return $settings;
    }

    /**
     * Whether visitors may send files with their messages. On unless the
     * page's owner switched it off.
     */
    public function allowsAttachments(ChannelDeployment $page): bool
    {
        return (bool) ($page->settings['allow_attachments'] ?? true);
    }

    /**
     * Messages the page answers per day: its own limit, never above the
     * platform's.
     */
    public function dailyLimit(ChannelDeployment $page): int
    {
        $platform = (int) app(ChannelSettings::class)->limit(Channel::Hosted, 'daily_message_limit');
        $own = $page->settings['daily_message_limit'] ?? null;

        return $own === null ? $platform : max(1, min($platform, (int) $own));
    }

    public function needsPassword(ChannelDeployment $page): bool
    {
        return filled($page->settings['password_hash'] ?? null);
    }

    /**
     * A token that unlocks the page for a while, or null for a wrong password.
     */
    public function unlock(ChannelDeployment $page, string $password): ?string
    {
        if (! $this->needsPassword($page) || ! Hash::check($password, (string) $page->settings['password_hash'])) {
            return null;
        }

        return Crypt::encryptString((string) json_encode([
            'page' => $page->id,
            'password' => $this->passwordFingerprint($page),
            'expires' => now()->addHours((int) config('channels.hosted.access_hours'))->getTimestamp(),
        ]));
    }

    /**
     * Ties an unlock to the password it was unlocked with: once the
     * password changes, whoever knew the old one is asked again.
     */
    private function passwordFingerprint(ChannelDeployment $page): string
    {
        return hash('sha256', (string) ($page->settings['password_hash'] ?? ''));
    }

    public function isUnlocked(ChannelDeployment $page, ?string $token): bool
    {
        if (! $this->needsPassword($page)) {
            return true;
        }

        $access = $this->open($token);

        return ($access['page'] ?? null) === $page->id
            && ($access['expires'] ?? 0) > time()
            && hash_equals($this->passwordFingerprint($page), (string) ($access['password'] ?? ''));
    }

    /**
     * Whether the workspace's plan lets its pages hide the badge.
     */
    public function canRemoveBranding(ChannelDeployment $page): bool
    {
        return (bool) $page->workspace?->currentPlan()?->hasFeature(Feature::RemoveBranding);
    }

    /**
     * Whether the badge shows: always, unless the workspace's plan lets it
     * hide the badge and the page asks to.
     */
    public function showsBranding(ChannelDeployment $page): bool
    {
        if ((bool) ($page->settings['show_branding'] ?? true)) {
            return true;
        }

        return ! $this->canRemoveBranding($page);
    }

    public function brandingUrl(): string
    {
        return config('app.frontend_url').'/signup?'.http_build_query([
            'utm_source' => 'agent_page_badge',
            'utm_medium' => 'referral',
            'utm_campaign' => 'hosted_agent',
        ]);
    }

    /**
     * A visitor's token for their conversation on this page.
     */
    public function visitorToken(ChannelDeployment $page, string $conversationId): string
    {
        return Crypt::encryptString((string) json_encode(['page' => $page->id, 'conversation' => $conversationId]));
    }

    /**
     * The conversation a visitor token is for, when it is for this page.
     */
    public function conversationIdFor(ChannelDeployment $page, ?string $token): ?string
    {
        $visitor = $this->open($token);

        return ($visitor['page'] ?? null) === $page->id ? ($visitor['conversation'] ?? null) : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function open(?string $token): ?array
    {
        if (blank($token)) {
            return null;
        }

        try {
            $decoded = json_decode(Crypt::decryptString((string) $token), true);
        } catch (DecryptException) {
            return null;
        }

        return is_array($decoded) ? $decoded : null;
    }
}
