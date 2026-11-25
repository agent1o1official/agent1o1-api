<?php

namespace App\Http\Controllers\Webhooks;

use App\Actions\Agents\ResolveAgentActionsAction;
use App\Http\Controllers\Controller;
use App\Jobs\Channels\HandleSlackAgentChoiceJob;
use App\Models\Agents\AgentAction;
use App\Models\Agents\WorkspaceAgentPolicy;
use App\Models\Assistant\AssistantSlackInstall;
use App\Models\Channels\ChannelDeployment;
use App\Models\Channels\ChannelMessage;
use App\Models\User;
use App\Services\Agents\Approvals\ChatApprovalLinks;
use App\Services\Channels\ChannelIdentities;
use App\Services\Channels\SealedValues;
use App\Services\Channels\Slack\SlackAdapter;
use App\Services\Channels\Slack\SlackMarkdown;
use App\Services\Channels\Slack\SlackResponseUrl;
use App\Services\Channels\Slack\SlackSignature;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\ValidationException;

/**
 * The platform Slack app's interactivity endpoint: buttons on messages
 * agents post (approve/reject, a question's answers, picking an agent).
 * Slack signs the request; each button's value is sealed by us, so it can
 * be trusted to name the action, answer or agent it shows.
 *
 * Unlike the buttons on approval notifications (`SlackAgentActionController`),
 * the person clicking is known here: their Slack account is matched to a
 * member, and only a member allowed to decide may.
 *
 * Slack ignores the response body for button clicks, so the outcome goes
 * to the click's `response_url` (`SlackResponseUrl`).
 */
class SlackInteractionsController extends Controller
{
    public function __construct(
        private readonly SlackSignature $signature,
        private readonly ChatApprovalLinks $approvalLinks,
        private readonly SealedValues $sealed,
        private readonly ResolveAgentActionsAction $resolve,
        private readonly ChannelIdentities $identities,
        private readonly SlackAdapter $slack,
        private readonly SlackResponseUrl $responses,
    ) {}

    public function __invoke(Request $request): Response
    {
        abort_unless($this->signature->verify($request), 401, 'Invalid Slack signature.');

        $payload = json_decode((string) $request->input('payload'), true);

        if (! is_array($payload) || ($payload['type'] ?? null) !== 'block_actions') {
            return response()->noContent(200);
        }

        $install = AssistantSlackInstall::query()->where('slack_team_id', (string) ($payload['team']['id'] ?? ''))->first();
        $value = (string) ($payload['actions'][0]['value'] ?? '');
        $slackUserId = (string) ($payload['user']['id'] ?? '');

        if ($install === null || $value === '' || $slackUserId === '') {
            $this->tell($payload, 'This app is no longer connected to this workspace.');

            return response()->noContent(200);
        }

        if (($approval = $this->approvalLinks->decode($value)) !== null) {
            $this->decide($payload, $install, $slackUserId, $approval);

            return response()->noContent(200);
        }

        $opened = $this->sealed->open($value);

        match ($opened['kind'] ?? null) {
            'answer' => $this->answer($payload, $install, $slackUserId, $opened),
            'pick' => $this->pick($payload, $install, $slackUserId, $opened),
            default => $this->tell($payload, 'This button has expired.'),
        };

        return response()->noContent(200);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array{action_id: string, decision: string}  $approval
     */
    private function decide(array $payload, AssistantSlackInstall $install, string $slackUserId, array $approval): void
    {
        $action = AgentAction::query()->find($approval['action_id']);

        if ($action === null || $action->workspace_id !== $install->workspace_id) {
            $this->tell($payload, 'This action no longer exists.');

            return;
        }

        if (! WorkspaceAgentPolicy::forWorkspace($action->workspace_id)->allow_chat_approvals) {
            $this->tell($payload, 'This workspace only allows deciding agent actions in the app.');

            return;
        }

        if (! $action->status->isAwaitingDecision()) {
            $this->tell($payload, "Already {$action->status->value}.");

            return;
        }

        $user = $this->member($install, $slackUserId);

        if ($user === null) {
            $this->tell($payload, "I couldn't match your Slack account to a member of this workspace.");

            return;
        }

        $approve = $approval['decision'] === ChatApprovalLinks::APPROVE;

        try {
            $decided = $this->resolve->execute($user, [['action_id' => $action->id, 'decision' => $approve ? 'approve' : 'reject']], 'slack');
        } catch (AuthorizationException) {
            $this->tell($payload, "You can't decide this action. Ask someone who may approve this agent's actions.");

            return;
        }

        if ($decided->isEmpty()) {
            $this->tell($payload, 'This action was already decided.');

            return;
        }

        $this->settle($payload, ($approve ? 'Approved' : 'Rejected')." `{$action->tool_name}` (<@{$slackUserId}>)");
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, string>  $opened
     */
    private function answer(array $payload, AssistantSlackInstall $install, string $slackUserId, array $opened): void
    {
        $action = AgentAction::query()->find($opened['action_id'] ?? null);

        if ($action === null || $action->workspace_id !== $install->workspace_id || ! $action->status->isAwaitingDecision()) {
            $this->tell($payload, 'This question was already answered.');

            return;
        }

        $user = $this->member($install, $slackUserId);

        if ($user === null) {
            $this->tell($payload, "I couldn't match your Slack account to a member of this workspace.");

            return;
        }

        try {
            $this->resolve->execute($user, [['action_id' => $action->id, 'decision' => 'answer', 'answer' => $opened['answer'] ?? '']], 'slack');
        } catch (AuthorizationException) {
            $this->tell($payload, 'Only the person the agent asked can answer.');

            return;
        } catch (ValidationException $e) {
            $this->tell($payload, (string) (collect($e->errors())->flatten()->first() ?? 'That answer doesn\'t fit the question.'));

            return;
        }

        $this->settle($payload, 'Answered: '.SlackMarkdown::escape($opened['answer'] ?? '')." (<@{$slackUserId}>)");
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, string>  $opened
     */
    private function pick(array $payload, AssistantSlackInstall $install, string $slackUserId, array $opened): void
    {
        $record = ChannelMessage::query()->find($opened['message_id'] ?? null);
        $deployment = ChannelDeployment::query()->onConnection($install)->find($opened['deployment_id'] ?? null);

        if ($record === null || $deployment === null) {
            $this->tell($payload, 'That agent is no longer available here.');

            return;
        }

        // Starting the turn calls Slack a few times: queued, so the click
        // is answered within three seconds.

        HandleSlackAgentChoiceJob::dispatch($record->id, $deployment->id, $slackUserId, (string) ($payload['response_url'] ?? ''));
    }

    private function member(AssistantSlackInstall $install, string $slackUserId): ?User
    {
        return $this->identities->forSender($install, $slackUserId, $this->slack)->user;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function tell(array $payload, string $text): void
    {
        $this->responses->tell((string) ($payload['response_url'] ?? ''), $text);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function settle(array $payload, string $outcome): void
    {
        $this->responses->settle((string) ($payload['response_url'] ?? ''), $outcome, (array) ($payload['message']['blocks'] ?? []));
    }
}
