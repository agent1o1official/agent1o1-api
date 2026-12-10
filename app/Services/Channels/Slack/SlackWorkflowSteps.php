<?php

namespace App\Services\Channels\Slack;

use Agent1o1\Agents\Actions\CreateAgentSessionAction;
use Agent1o1\Agents\AgentRunner;
use Agent1o1\Agents\Enums\Channel;
use Agent1o1\Toolbox\Runs\RunStatus;
use Agent1o1\Workflows\Actions\StartWorkflowRunAction;
use Agent1o1\Workflows\Exceptions\WorkflowValidationException;
use App\Authorization\WorkspaceContext;
use App\Contracts\Channels\SlackWorkspace;
use App\Enums\Workspaces\Permission;
use App\Exceptions\InsufficientCreditsException;
use App\Exceptions\UsageBlockedException;
use App\Exceptions\WorkspaceSuspendedException;
use App\Jobs\Agents\RunAgentTurnJob;
use App\Models\Agents\AgentSession;
use App\Models\Channels\ChannelDeployment;
use App\Models\Channels\SlackAppConnection;
use App\Models\Channels\SlackWorkflowStep;
use App\Models\Runs\Run;
use App\Models\User;
use App\Models\Workflows\Workflow;
use App\Models\Workspaces\Workspace;
use App\Services\Channels\ChannelAvailability;
use App\Services\Channels\ChannelIdentities;
use App\Services\Channels\ChannelLimits;
use App\Services\Channels\ChannelLinks;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Str;

/**
 * Agents and workflows as steps in Slack's Workflow Builder ("custom
 * steps"). Slack runs a step by sending `function_executed`; the step
 * starts an agent turn or a workflow run, waits on it (`SlackWorkflowStep`)
 * and, when the run ends, hands Slack its outputs or its error
 * (`CompleteSlackWorkflowSteps`).
 *
 * - `ask_agent`: asks an agent deployed on the Slack app a question. On an
 *   agent's own app the agent is fixed; on the platform's app the step
 *   names it. Outputs `answer` and `conversation_link`.
 * - `run_workflow` (platform app): runs a published workflow of the linked
 *   workspace with a JSON object as input, only one whose managers turned
 *   on "Allow running from Slack" (`allow_slack_runs`). Outputs `status`,
 *   `output` and `run_link`.
 *
 * A step acts for the person in its "Asked by" input, matched to a member
 * like a channel message's sender, with that member's permissions: Slack
 * workflows can't borrow anyone else's access.
 */
class SlackWorkflowSteps
{
    public const string EVENT = 'function_executed';

    public const string ASK_AGENT = 'ask_agent';

    public const string RUN_WORKFLOW = 'run_workflow';

    public const string TRIGGER_TYPE = 'slack_workflow';

    private const int MAX_OUTPUT_CHARS = 9_000;

    public function __construct(
        private readonly SlackApi $slack,
        private readonly SlackAdapter $adapter,
        private readonly ChannelIdentities $identities,
        private readonly ChannelAvailability $availability,
        private readonly ChannelLimits $limits,
        private readonly CreateAgentSessionAction $createSession,
        private readonly AgentRunner $runner,
        private readonly StartWorkflowRunAction $startWorkflowRun,
    ) {}

    /**
     * @param  array<string, mixed>  $event
     */
    public static function isStepEvent(array $event): bool
    {
        return ($event['type'] ?? null) === self::EVENT
            && filled($event['function_execution_id'] ?? null)
            && filled($event['bot_access_token'] ?? null)
            && filled($event['function']['callback_id'] ?? null);
    }

    /**
     * The steps for the app's manifest (`functions`): on an agent's own app,
     * only asking that agent.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function definitions(?string $agentName = null): array
    {
        $askedBy = [
            'type' => 'slack#/types/user_id',
            'title' => 'Asked by',
            'description' => 'The person the agent acts for. They must be a member of the Agent1o1 workspace.',
        ];

        $answerOutputs = [
            'properties' => [
                'answer' => ['type' => 'string', 'title' => 'Answer', 'description' => 'The agent\'s answer, in Markdown.'],
                'conversation_link' => ['type' => 'string', 'title' => 'Conversation link', 'description' => 'The conversation in Agent1o1.'],
            ],
            'required' => ['answer'],
        ];

        if ($agentName !== null) {
            return [
                self::ASK_AGENT => [
                    'title' => Str::limit("Ask {$agentName}", 60, ''),
                    'description' => Str::limit("Ask {$agentName} a question and use the answer in later steps.", 200, ''),
                    'input_parameters' => [
                        'properties' => [
                            'question' => ['type' => 'string', 'title' => 'Question', 'description' => 'What to ask the agent.'],
                            'asked_by' => $askedBy,
                        ],
                        'required' => ['question', 'asked_by'],
                    ],
                    'output_parameters' => $answerOutputs,
                ],
            ];
        }

        return [
            self::ASK_AGENT => [
                'title' => 'Ask an Agent1o1 agent',
                'description' => 'Ask an agent deployed to Slack a question and use the answer in later steps.',
                'input_parameters' => [
                    'properties' => [
                        'agent' => ['type' => 'string', 'title' => 'Agent', 'description' => 'The agent\'s name, as in Agent1o1.'],
                        'question' => ['type' => 'string', 'title' => 'Question', 'description' => 'What to ask the agent.'],
                        'asked_by' => $askedBy,
                    ],
                    'required' => ['agent', 'question', 'asked_by'],
                ],
                'output_parameters' => $answerOutputs,
            ],
            self::RUN_WORKFLOW => [
                'title' => 'Run an Agent1o1 workflow',
                'description' => 'Run a published workflow and use its output in later steps.',
                'input_parameters' => [
                    'properties' => [
                        'workflow' => ['type' => 'string', 'title' => 'Workflow', 'description' => 'The workflow\'s name, as in Agent1o1.'],
                        'input' => ['type' => 'string', 'title' => 'Input', 'description' => 'Optional. A JSON object, like {"email": "sam@example.com"}.'],
                        'asked_by' => $askedBy,
                    ],
                    'required' => ['workflow', 'asked_by'],
                ],
                'output_parameters' => [
                    'properties' => [
                        'status' => ['type' => 'string', 'title' => 'Status', 'description' => 'completed, failed or cancelled.'],
                        'output' => ['type' => 'string', 'title' => 'Output', 'description' => 'The run\'s output, as JSON.'],
                        'run_link' => ['type' => 'string', 'title' => 'Run link', 'description' => 'The run in Agent1o1.'],
                    ],
                    'required' => ['status'],
                ],
            ],
        ];
    }

    /**
     * Starts the step's run, or tells Slack why it can't. An execution
     * Slack sends again is started once.
     *
     * @param  array<string, mixed>  $event  an event `isStepEvent()` accepts
     */
    public function start(SlackWorkspace&Model $install, array $event): void
    {
        $executionId = (string) $event['function_execution_id'];
        $token = (string) $event['bot_access_token'];
        $callbackId = (string) $event['function']['callback_id'];
        $inputs = is_array($event['inputs'] ?? null) ? $event['inputs'] : [];

        if (SlackWorkflowStep::query()->where('function_execution_id', $executionId)->exists()) {
            return;
        }

        try {
            $step = SlackWorkflowStep::query()->create([
                'workspace_id' => $install->workspaceKey(),
                'connection_type' => $install->getMorphClass(),
                'connection_id' => $install->getKey(),
                'function_execution_id' => $executionId,
                'callback_id' => $callbackId,
                'execution_token' => $token,
            ]);
        } catch (UniqueConstraintViolationException) {
            return;
        }

        try {
            $run = match ($callbackId) {
                self::ASK_AGENT => $this->askAgent($install, $step, $inputs),
                self::RUN_WORKFLOW => $this->runWorkflow($install, $step, $inputs),
                default => throw new SlackStepRefused('This step isn\'t one Agent1o1 knows. Update the Slack app from its manifest.'),
            };
        } catch (SlackStepRefused $e) {
            $step->forceFill(['completed_at' => now()])->save();
            $this->slack->failFunction($token, $executionId, $e->getMessage());

            return;
        }

        // A run that already ended (a fast workflow) is finished here: its
        // end may have come before the step knew its run.
        if ($run->fresh()?->status->isTerminal()) {
            $this->finish($run->fresh());
        }
    }

    /**
     * Hands Slack the outcome of the step waiting on `$run`, once.
     */
    public function finish(Run $run): void
    {
        $step = SlackWorkflowStep::query()->where('run_id', $run->id)->whereNull('completed_at')->first();

        if ($step === null || ! $run->status->isTerminal()) {
            return;
        }

        $token = (string) $step->execution_token;

        if ($run->status === RunStatus::Completed) {
            $this->slack->completeFunction($token, $step->function_execution_id, $this->outputs($step, $run));
        } else {
            $what = $step->callback_id === self::ASK_AGENT ? 'The agent' : 'The workflow';
            $this->slack->failFunction($token, $step->function_execution_id, $run->status === RunStatus::Cancelled
                ? "{$what} was stopped before it finished."
                : "{$what} couldn't finish. See the run in Agent1o1: ".$this->runLink($run));
        }

        $step->forceFill(['completed_at' => now()])->save();
    }

    /**
     * @param  array<string, mixed>  $inputs
     */
    private function askAgent(SlackWorkspace&Model $install, SlackWorkflowStep $step, array $inputs): Run
    {
        $question = trim((string) ($inputs['question'] ?? ''));

        if ($question === '') {
            throw new SlackStepRefused('Give the step a question to ask.');
        }

        $deployment = $this->deployment($install, (string) ($inputs['agent'] ?? ''));
        $user = $this->member($install, $deployment->workspace, $inputs, Permission::AgentChat, 'chat with agents');

        if (! $this->availability->canReceive($deployment)) {
            throw new SlackStepRefused("{$deployment->agent->name} isn't answering on Slack right now.");
        }

        if ($this->limits->reached($deployment->agent, Channel::Slack)) {
            throw new SlackStepRefused("{$deployment->agent->name} has used its monthly credits for Slack.");
        }

        $session = $this->createSession->execute($deployment->agent, $user, Str::limit($question, 80));
        $session->forceFill(['origin' => Channel::Slack])->save();

        try {
            $run = $this->runner->beginTurn($session, $question, self::TRIGGER_TYPE);
        } catch (InsufficientCreditsException|UsageBlockedException|WorkspaceSuspendedException) {
            throw new SlackStepRefused('This Agent1o1 workspace can\'t start new work right now (credits or usage limit). An admin can check in the app.');
        }

        $step->forceFill(['run_id' => $run->id])->save();
        RunAgentTurnJob::dispatch($run->id);

        return Run::of($run);
    }

    /**
     * @param  array<string, mixed>  $inputs
     */
    private function runWorkflow(SlackWorkspace&Model $install, SlackWorkflowStep $step, array $inputs): Run
    {
        if ($install instanceof SlackAppConnection) {
            throw new SlackStepRefused('An agent\'s own Slack app can only ask its agent. Use the Agent1o1 app to run workflows.');
        }

        $workspace = Workspace::query()->findOrFail($install->workspaceKey());
        $user = $this->member($install, $workspace, $inputs, Permission::RunTrigger, 'run workflows');
        $name = trim((string) ($inputs['workflow'] ?? ''));

        $matches = Workflow::query()
            ->where('workspace_id', $workspace->id)
            ->where('is_internal', false)
            ->whereNotNull('current_version_id')
            ->whereRaw('lower(name) = ?', [Str::lower($name)])
            ->get();

        if ($matches->count() > 1) {
            throw new SlackStepRefused("More than one workflow is called \"{$name}\". Rename one in Agent1o1 so the step can tell them apart.");
        }

        if ($matches->isEmpty()) {
            throw new SlackStepRefused("There's no published workflow called \"{$name}\" in Agent1o1.");
        }

        if (! $matches->sole()->allow_slack_runs) {
            throw new SlackStepRefused("\"{$matches->sole()->name}\" can't be run from Slack. Someone who manages it can turn on \"Allow running from Slack\" under Access & Governance in Agent1o1.");
        }

        $input = $this->workflowInput((string) ($inputs['input'] ?? ''));

        try {
            $run = $this->startWorkflowRun->execute($matches->sole(), $input, $user, self::TRIGGER_TYPE);
        } catch (WorkflowValidationException $e) {
            throw new SlackStepRefused('The workflow can\'t run: '.implode(' ', $e->errors()));
        } catch (InsufficientCreditsException|UsageBlockedException|WorkspaceSuspendedException) {
            throw new SlackStepRefused('This Agent1o1 workspace can\'t start new work right now (credits or usage limit). An admin can check in the app.');
        }

        $step->forceFill(['run_id' => $run->id])->save();

        return Run::of($run);
    }

    /**
     * The live Slack deployment of the agent to ask: an agent's own app's
     * agent, or the one the step names on the platform's app.
     */
    private function deployment(SlackWorkspace&Model $install, string $agentName): ChannelDeployment
    {
        $live = ChannelDeployment::query()
            ->onConnection($install)
            ->where('channel', Channel::Slack)
            ->live()
            ->with(['agent', 'workspace'])
            ->get();

        $deployment = $install instanceof SlackAppConnection
            ? $live->firstWhere('agent_id', $install->agent_id)
            : $live->first(fn (ChannelDeployment $d): bool => Str::lower($d->agent->name) === Str::lower(trim($agentName))
                || Str::lower((string) $d->agent->slug) === Str::lower(trim($agentName)));

        if ($deployment === null) {
            $names = $live->map(fn (ChannelDeployment $d): string => $d->agent->name)->unique()->implode(', ');

            throw new SlackStepRefused($names === ''
                ? 'No agent is set up to answer on this Slack app.'
                : "No agent called \"{$agentName}\" answers on Slack. Agents you can ask: {$names}.");
        }

        return $deployment;
    }

    /**
     * The member in the step's "Asked by", allowed to do `$permission`.
     *
     * @param  array<string, mixed>  $inputs
     */
    private function member(SlackWorkspace&Model $install, Workspace $workspace, array $inputs, Permission $permission, string $doing): User
    {
        $slackUserId = trim((string) ($inputs['asked_by'] ?? ''));
        $user = $slackUserId === '' ? null : $this->identities->forSender($install, $slackUserId, $this->adapter)->user;

        if ($user === null) {
            throw new SlackStepRefused("Set \"Asked by\" to a person who is a member of {$workspace->name} in Agent1o1, with the same email address.");
        }

        if (! (WorkspaceContext::resolveRole($workspace, $user)?->has($permission) ?? false)) {
            throw new SlackStepRefused("The person in \"Asked by\" isn't allowed to {$doing} in {$workspace->name}.");
        }

        return $user;
    }

    /**
     * @return array<string, mixed>
     */
    private function workflowInput(string $input): array
    {
        if (trim($input) === '') {
            return [];
        }

        $decoded = json_decode($input, true);

        if (! is_array($decoded) || (array_is_list($decoded) && $decoded !== [])) {
            throw new SlackStepRefused('The workflow\'s input must be a JSON object, like {"email": "sam@example.com"}.');
        }

        return $decoded;
    }

    /**
     * @return array<string, string>
     */
    private function outputs(SlackWorkflowStep $step, Run $run): array
    {
        if ($step->callback_id === self::ASK_AGENT) {
            $session = $run->runnable;

            return array_filter([
                'answer' => Str::limit(trim((string) ($run->output['text'] ?? '')) ?: 'Done.', self::MAX_OUTPUT_CHARS),
                'conversation_link' => $session instanceof AgentSession ? ChannelLinks::session($session) : null,
            ], fn (?string $value): bool => $value !== null);
        }

        return [
            'status' => $run->status->value,
            'output' => Str::limit((string) json_encode($run->output ?? (object) [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), self::MAX_OUTPUT_CHARS),
            'run_link' => $this->runLink($run),
        ];
    }

    private function runLink(Run $run): string
    {
        return config('app.frontend_url')."/{$run->workspace_id}/trail?run={$run->id}";
    }
}
