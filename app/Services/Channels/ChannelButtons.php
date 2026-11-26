<?php

namespace App\Services\Channels;

use App\Actions\Agents\ResolveAgentActionsAction;
use App\Contracts\Channels\ChannelAdapter;
use App\Contracts\Channels\ChannelConnection;
use App\Jobs\Channels\HandleAgentChoiceJob;
use App\Models\Agents\AgentAction;
use App\Models\Agents\WorkspaceAgentPolicy;
use App\Models\Channels\ChannelDeployment;
use App\Models\Channels\ChannelMessage;
use App\Models\User;
use App\Services\Agents\Approvals\ChatApprovalLinks;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

/**
 * A button clicked on a message an agent posted, on any channel: approve or
 * reject a waiting action, answer the agent's question, or pick which agent
 * answers. Each button's value is sealed by us (`ChatApprovalLinks`,
 * `SealedValues`), so it can be trusted to name what it shows; the person
 * clicking is matched to a member, and only a member allowed to decide may.
 *
 * The channel shows the outcome: `settled` replaces the buttons (it was
 * decided), otherwise only the clicker is told why not.
 */
class ChannelButtons
{
    public function __construct(
        private readonly ChatApprovalLinks $approvalLinks,
        private readonly SealedValues $sealed,
        private readonly ResolveAgentActionsAction $resolve,
        private readonly ChannelIdentities $identities,
        private readonly ChannelAdapters $adapters,
    ) {}

    public function click(ChannelConnection&Model $connection, ChannelAdapter $adapter, string $externalUserId, string $value, string $mention): ButtonOutcome
    {
        if (($approval = $this->approvalLinks->decode($value)) !== null) {
            return $this->decide($connection, $adapter, $externalUserId, $approval, $mention);
        }

        $opened = $this->sealed->open($value);

        return match ($opened['kind'] ?? null) {
            'answer' => $this->answer($connection, $adapter, $externalUserId, $opened, $mention),
            'pick' => $this->pick($connection, $externalUserId, $opened),
            default => ButtonOutcome::refused('This button has expired.'),
        };
    }

    /**
     * @param  array{action_id: string, decision: string}  $approval
     */
    private function decide(ChannelConnection&Model $connection, ChannelAdapter $adapter, string $externalUserId, array $approval, string $mention): ButtonOutcome
    {
        $action = AgentAction::query()->find($approval['action_id']);

        if ($action === null || $action->workspace_id !== $connection->workspaceKey()) {
            return ButtonOutcome::refused('This action no longer exists.');
        }

        if (! $connection->provesSenders() || ! WorkspaceAgentPolicy::forWorkspace($action->workspace_id)->allow_chat_approvals) {
            return ButtonOutcome::refused('This one is decided in the app.');
        }

        if (! $action->status->isAwaitingDecision()) {
            return ButtonOutcome::refused("Already {$action->status->value}.");
        }

        $user = $this->member($connection, $adapter, $externalUserId);

        if ($user === null) {
            return ButtonOutcome::refused("I couldn't match your account to a member of this workspace.");
        }

        $approve = $approval['decision'] === ChatApprovalLinks::APPROVE;

        try {
            $decided = $this->resolve->execute($user, [['action_id' => $action->id, 'decision' => $approve ? 'approve' : 'reject']], $adapter->channel()->value);
        } catch (AuthorizationException) {
            return ButtonOutcome::refused("You can't decide this action. Ask someone who may approve this agent's actions.");
        }

        if ($decided->isEmpty()) {
            return ButtonOutcome::refused('This action was already decided.');
        }

        return ButtonOutcome::settled(($approve ? 'Approved' : 'Rejected')." `{$action->tool_name}` ({$mention})");
    }

    /**
     * @param  array<string, string>  $opened
     */
    private function answer(ChannelConnection&Model $connection, ChannelAdapter $adapter, string $externalUserId, array $opened, string $mention): ButtonOutcome
    {
        $action = AgentAction::query()->find($opened['action_id'] ?? null);

        if ($action === null || $action->workspace_id !== $connection->workspaceKey() || ! $action->status->isAwaitingDecision()) {
            return ButtonOutcome::refused('This question was already answered.');
        }

        $user = $this->member($connection, $adapter, $externalUserId);

        if ($user === null) {
            return ButtonOutcome::refused("I couldn't match your account to a member of this workspace.");
        }

        try {
            $this->resolve->execute($user, [['action_id' => $action->id, 'decision' => 'answer', 'answer' => $opened['answer'] ?? '']], $adapter->channel()->value);
        } catch (AuthorizationException) {
            return ButtonOutcome::refused('Only the person the agent asked can answer.');
        } catch (ValidationException $e) {
            return ButtonOutcome::refused((string) (collect($e->errors())->flatten()->first() ?? 'That answer doesn\'t fit the question.'));
        }

        return ButtonOutcome::settled('Answered: '.($opened['answer'] ?? '')." ({$mention})");
    }

    /**
     * Starting the turn calls the channel a few times, so it is queued and
     * the click answered at once.
     *
     * @param  array<string, string>  $opened
     */
    private function pick(ChannelConnection&Model $connection, string $externalUserId, array $opened): ButtonOutcome
    {
        $record = ChannelMessage::query()->find($opened['message_id'] ?? null);
        $deployment = ChannelDeployment::query()->onConnection($connection)->with('agent')->find($opened['deployment_id'] ?? null);

        if ($record === null || $deployment?->agent === null) {
            return ButtonOutcome::refused('That agent is no longer available here.');
        }

        // Checked before the picker is settled, so someone else's click
        // doesn't take the buttons away from the person who asked.
        if ((string) ($record->payload['external_user_id'] ?? '') !== $externalUserId) {
            return ButtonOutcome::refused('Only the person who asked can pick the agent.');
        }

        HandleAgentChoiceJob::dispatch($record->id, $deployment->id, $externalUserId);

        return ButtonOutcome::settled("Asking *{$deployment->agent->name}*", keepMessage: false);
    }

    private function member(ChannelConnection&Model $connection, ChannelAdapter $adapter, string $externalUserId): ?User
    {
        return $this->identities->forSender($connection, $externalUserId, $adapter)->user;
    }
}
