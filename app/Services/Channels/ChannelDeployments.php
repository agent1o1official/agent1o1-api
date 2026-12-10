<?php

namespace App\Services\Channels;

use Agent1o1\Agents\Enums\Channel;
use App\Enums\Channels\DeploymentScope;
use App\Models\Agents\Agent;
use App\Models\Channels\ChannelDeployment;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

/**
 * Deploys an agent on a connection, from the app or from the channel itself
 * (`/agent1o1 use <agent>`). A place has one agent: deploying a second one
 * as the default, or in a channel another agent owns, is refused with who
 * holds it, rather than silently taking it over.
 */
class ChannelDeployments
{
    /**
     * @param  array<string, mixed>|null  $settings  replaces the deployment's settings when given
     */
    public function deploy(Agent $agent, Channel $channel, Model $connection, DeploymentScope $scope, ?string $externalRef, ?string $externalName, ?User $by, bool $replace = false, ?array $settings = null): ChannelDeployment
    {
        $ref = match ($scope) {
            DeploymentScope::Default => '',
            DeploymentScope::Channel => (string) $externalRef,
            DeploymentScope::Available => $agent->id,
        };

        if ($scope === DeploymentScope::Channel && $ref === '') {
            throw ValidationException::withMessages(['external_ref' => 'Pick the channel the agent should answer in.']);
        }

        $existing = ChannelDeployment::query()
            ->onConnection($connection)
            ->where('channel', $channel)
            ->where('scope', $scope)
            ->where('external_ref', $ref)
            ->with('agent')
            ->first();

        if ($existing !== null && $existing->agent_id !== $agent->id && $existing->agent !== null && ! $replace) {
            throw ValidationException::withMessages(['scope' => $scope === DeploymentScope::Default
                ? "{$existing->agent->name} is already the default agent here."
                : "{$existing->agent->name} already answers in this channel."]);
        }

        $deployment = $existing ?? new ChannelDeployment([
            'connection_type' => $connection->getMorphClass(),
            'connection_id' => $connection->getKey(),
            'scope' => $scope,
            'external_ref' => $ref,
        ]);

        $deployment->fill([
            'workspace_id' => $agent->workspace_id,
            'agent_id' => $agent->id,
            'channel' => $channel,
            'external_name' => $externalName ?? $deployment->external_name,
            'settings' => $settings ?? $deployment->settings,
            'enabled' => true,
            'created_by' => $by->id ?? $deployment->created_by,
        ]);

        try {
            $deployment->save();
        } catch (UniqueConstraintViolationException) {
            // An address or page link another workspace took meanwhile.
            throw ValidationException::withMessages(['external_ref' => 'That is already taken. Pick another.']);
        }

        return $deployment;
    }
}
