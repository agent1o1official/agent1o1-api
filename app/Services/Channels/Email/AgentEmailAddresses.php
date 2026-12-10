<?php

namespace App\Services\Channels\Email;

use Agent1o1\Agents\Enums\Channel;
use App\Models\Agents\Agent;
use App\Models\Channels\ChannelDeployment;
use Illuminate\Support\Str;

/**
 * Agents' email addresses: `<local part>@<domain>` on the platform's agent
 * mail domain (config `channels.email.domain`). A local part is unique
 * across all workspaces and can't take a reserved name or the assistant's
 * own address.
 */
class AgentEmailAddresses
{
    /**
     * Lowercase letters, digits, dots and dashes; starts and ends with a
     * letter or digit.
     */
    public const string LOCAL_PART_PATTERN = '/^[a-z0-9](?:[a-z0-9.-]{0,62}[a-z0-9])?$/';

    public function domain(): string
    {
        return Str::lower((string) config('channels.email.domain'));
    }

    public function address(string $localPart): string
    {
        return "{$localPart}@{$this->domain()}";
    }

    /**
     * The local part of an address on the agent domain, or null for any
     * other address.
     */
    public function localPartOf(string $address): ?string
    {
        $address = Str::lower(trim($address));

        return Str::endsWith($address, '@'.$this->domain()) ? Str::before($address, '@') : null;
    }

    /**
     * Why `$localPart` can't be an agent's address, or null when it can.
     */
    public function problemWith(string $localPart, ?string $exceptDeploymentId = null): ?string
    {
        if (preg_match(self::LOCAL_PART_PATTERN, $localPart) !== 1 || str_contains($localPart, '..')) {
            return 'Use lowercase letters, numbers, dots and dashes, starting and ending with a letter or number.';
        }

        if (in_array($localPart, $this->reserved(), true)) {
            return 'That address is reserved. Pick another.';
        }

        $taken = ChannelDeployment::query()
            ->where('channel', Channel::Email)
            ->where('external_ref', $localPart)
            ->when($exceptDeploymentId !== null, fn ($query) => $query->whereKeyNot($exceptDeploymentId))
            ->exists();

        return $taken ? 'That address is already taken. Pick another.' : null;
    }

    /**
     * A free address for `$agent`, from its name: `sales-bot`, else
     * `sales-bot-2`, and so on.
     */
    public function suggest(Agent $agent): string
    {
        $base = trim(Str::limit(Str::slug($agent->name), 50, ''), '-') ?: 'agent';

        for ($n = 1; $n < 1000; $n++) {
            $candidate = $n === 1 ? $base : "{$base}-{$n}";

            if ($this->problemWith($candidate) === null) {
                return $candidate;
            }
        }

        return $base.'-'.Str::lower(Str::random(6));
    }

    /**
     * @return list<string>
     */
    private function reserved(): array
    {
        return array_values(array_unique(array_map(fn (string $part): string => Str::lower($part), [
            ...(array) config('channels.email.reserved'),
            (string) config('assistant.brand.email_local_part'),
            ...array_map('strval', (array) config('assistant.brand.email_aliases')),
        ])));
    }
}
