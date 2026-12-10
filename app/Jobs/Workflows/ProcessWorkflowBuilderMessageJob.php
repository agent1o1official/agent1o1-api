<?php

namespace App\Jobs\Workflows;

use Agent1o1\Inference\Support\TimedPrompt;
use Agent1o1\Inference\Usage\ResponseUsage;
use App\Actions\Billing\DeductCreditsAction;
use App\Ai\Agents\Builder\WorkflowBuilderAgent;
use App\Ai\Agents\Builder\WorkflowBuilderTitleAgent;
use App\Ai\Support\BuilderMessageReferences;
use App\Ai\Support\InlinedAttachments;
use App\Ai\Tools\WorkflowBuilder\SubmitWorkflowTitleTool;
use App\Broadcasting\LiveStream;
use App\Enums\Billing\CreditTransactionType;
use App\Enums\Queue;
use App\Enums\Workflows\BuilderMessageStatus;
use App\Events\Workflows\WorkflowBuilderActivity;
use App\Models\Workflows\Builder\WorkflowBuilderMessage;
use App\Models\Workflows\Builder\WorkflowBuilderSession;
use App\Services\Billing\CreditMeter;
use App\Services\Workflows\DraftDiff;
use App\Services\Workflows\WorkflowBuilderModel;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Str;
use Laravel\Ai\Exceptions\StreamErrorException;
use Laravel\Ai\Responses\Data\FinishReason;
use Laravel\Ai\Responses\StreamableAgentResponse;
use Laravel\Ai\Responses\StreamedAgentResponse;
use Laravel\Ai\Streaming\Events\Error as StreamError;
use Laravel\Ai\Streaming\Events\StreamEnd;
use Laravel\Ai\Streaming\Events\TextDelta;
use Laravel\Ai\Streaming\Events\ToolCall;
use Laravel\Ai\Streaming\Events\ToolResult;
use RuntimeException;
use Throwable;

/**
 * One workflow-builder chat turn: streams `WorkflowBuilderAgent`'s reply,
 * broadcasting its text (batched), tool calls and draft changes as they
 * happen (`WorkflowBuilderActivity`, all on the reply's `LiveStream`, so
 * numbered and kept for catch-up: see `streamId()`), then writes the
 * finished reply (with a summary of what it changed) onto the pending
 * assistant message `SendWorkflowBuilderMessageAction` created, and charges
 * the turn.
 *
 * Never retried: the tools have already edited the draft by the time a turn
 * fails, and replaying the prompt against that half-edited draft would do
 * the work twice. A failed turn is marked failed and left for the user to
 * resend. Failed turns aren't charged, matching `RecordRunCreditUsage`.
 */
class ProcessWorkflowBuilderMessageJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public const string FAILURE_MESSAGE = "The assistant couldn't finish this reply. Any changes it already made to the draft are kept: send your message again to continue.";

    /**
     * Appended when the agent used its whole step budget while still calling
     * tools, so a half-built draft isn't presented as a finished one.
     */
    public const string OUT_OF_STEPS_NOTE = "I ran out of steps before finishing. Everything I've built so far is on the canvas: say \"continue\" and I'll pick up where I left off.";

    /**
     * The `model_catalog` slug for the workflow-builder assistant itself
     * (not a user-selectable entry: see `ModelCatalog::is_internal`).
     * Adding/enabling a route on this slug lets it run on a cheaper open-weight
     * model with no UX change.
     */
    public const string MODEL_CATALOG_SLUG = 'workflow-builder-assistant';

    public int $timeout = 300;

    public int $tries = 1;

    public function __construct(
        public string $sessionId,
        public string $userMessageId,
        public string $assistantMessageId,
    ) {
        $this->onQueue(Queue::WorkflowBuilder->value);
    }

    public function handle(WorkflowBuilderModel $builderModel, CreditMeter $meter, DeductCreditsAction $deductCredits): void
    {
        $session = WorkflowBuilderSession::find($this->sessionId);
        $userMessage = WorkflowBuilderMessage::find($this->userMessageId);
        $reply = WorkflowBuilderMessage::find($this->assistantMessageId);

        if ($session === null || $userMessage === null || $reply?->processing_status !== BuilderMessageStatus::Pending) {
            return;
        }

        $reply->update(['processing_status' => BuilderMessageStatus::Processing]);

        $live = $this->openStream($session);
        $live->send($this->activity($session, 'status', ['status' => BuilderMessageStatus::Processing->value]));

        $graphBefore = $session->currentGraph();
        $lockVersionBefore = $session->draft_lock_version;

        // The member's pick, else the assistant's own model: see `WorkflowBuilderModel`.
        ['provider' => $provider, 'model' => $usedModel] = $builderModel->resolve($userMessage->modelCatalog, $session->workspace_id, $userMessage->user_id);

        // The model that answers is not always the one picked: a pick with no
        // working route falls back to the assistant's own, so what ran is
        // recorded on the reply, for the member to see.
        $reply->update(['model_catalog_id' => $usedModel?->id]);

        try {
            $response = $this->streamTurn($session, $userMessage, $provider, $live);
            $titleUsage = $this->autoTitle($session, $userMessage, $provider);
        } catch (Throwable $exception) {
            report($exception);
            $this->markFailed($session, $reply, $graphBefore, $live);

            return;
        }

        $session->refresh();

        $reply->update([
            'content' => $response['cut_off']
                ? trim($response['text']."\n\n".self::OUT_OF_STEPS_NOTE)
                : $response['text'],
            'processing_status' => BuilderMessageStatus::Completed,
            'actions' => DraftDiff::between($graphBefore, $session->currentGraph()),
            'draft_version_id' => $session->draft_lock_version > $lockVersionBefore
                ? $session->draftVersions()->latest()->latest('id')->value('id')
                : null,
        ]);

        $session->forceFill(['last_activity_at' => now()])->save();

        $deductCredits->execute(
            $session->workspace,
            CreditTransactionType::WorkflowBuilder,
            $reply->id,
            $meter->costForWorkflowBuilder($response['usage']) + ($titleUsage !== null ? $meter->costForWorkflowBuilder($titleUsage) : 0),
            'Workflow builder',
            allowOverdraft: true,
        );

        $live->send($this->activity($session, 'status', [
            'status' => BuilderMessageStatus::Completed->value,
            'title' => $session->title,
            'draft_lock_version' => $session->draft_lock_version,
        ]));
        $live->finish();
    }

    /**
     * The id of a reply's live stream: what `StreamReplay` keeps it under
     * and the catch-up endpoint reads.
     */
    public static function streamId(string $assistantMessageId): string
    {
        return "builder-message:{$assistantMessageId}";
    }

    /**
     * Reached when the worker itself gave up on the job (timeout, crash):
     * `handle()` catches everything that happens inside the turn.
     */
    public function failed(?Throwable $exception = null): void
    {
        $session = WorkflowBuilderSession::find($this->sessionId);
        $reply = WorkflowBuilderMessage::find($this->assistantMessageId);

        if ($session !== null && $reply !== null && $reply->processing_status?->isInFlight()) {
            $this->markFailed($session, $reply, null, $this->openStream($session));
        }
    }

    /**
     * @return array{text: string, usage: array<string, mixed>, cut_off: bool}
     */
    /**
     * @param  array<string, string>|null  $provider
     */
    private function streamTurn(WorkflowBuilderSession $session, WorkflowBuilderMessage $userMessage, ?array $provider, LiveStream $live): array
    {
        $startedAt = now();
        $finished = null;
        $endReason = null;
        $lastBroadcastLockVersion = $session->draft_lock_version;

        [$prompt, $attachments] = InlinedAttachments::split($userMessage->content, $userMessage->attachments);
        $prompt = collect([$prompt, BuilderMessageReferences::describe($userMessage)])->filter()->implode("\n\n");

        $stream = (new WorkflowBuilderAgent($session, $userMessage->id, $userMessage->user, $userMessage->mode))
            ->stream($prompt, $attachments, provider: $provider);

        $stream->then(function (StreamedAgentResponse $response) use (&$finished): void {
            $finished = $response;
        });

        try {
            $this->relayStream($session, $stream, $live, $endReason, $lastBroadcastLockVersion);
        } catch (StreamErrorException $exception) {
            throw new RuntimeException('Provider stream error: '.($exception->error->message ?? $exception->getMessage()), previous: $exception);
        }

        if ($finished === null) {
            throw new RuntimeException('The builder stream ended without a response.');
        }

        return [
            'text' => (string) ($stream->text ?? $finished->text),
            'usage' => ResponseUsage::from($finished, $startedAt),
            // The loop only ends on a tool-call step when MaxSteps ran out.
            'cut_off' => $endReason === FinishReason::ToolCalls->value,
        ];
    }

    /**
     * Broadcasts the stream's events to the canvas as they arrive, the
     * reply's text batched into chunks rather than one event per token. A
     * sub-agent's preliminary tool results are skipped: only the final
     * result of a call is shown.
     */
    private function relayStream(WorkflowBuilderSession $session, StreamableAgentResponse $stream, LiveStream $live, ?string &$endReason, int &$lastBroadcastLockVersion): void
    {
        foreach ($stream as $event) {
            if ($event instanceof ToolResult && $event->preliminary) {
                continue;
            }

            match (true) {
                $event instanceof TextDelta => $live->text($event->delta),
                $event instanceof ToolCall => $live->send($this->activity($session, 'tool-call', [
                    'id' => $event->toolCall->id,
                    'name' => $event->toolCall->name,
                    'arguments' => $event->toolCall->arguments,
                ])),
                $event instanceof ToolResult => $live->send($this->activity($session, 'tool-result', [
                    'id' => $event->toolResult->id,
                    'name' => $event->toolResult->name,
                    'output' => (string) ($event->error ?? $event->toolResult->result),
                    'successful' => $event->successful,
                ])),
                $event instanceof StreamError && ! $event->recoverable => throw new RuntimeException("Provider stream error: {$event->message}"),
                $event instanceof StreamEnd => $endReason = $event->reason,
                default => null,
            };

            // The tools share this session instance, so a draft edit shows
            // up here as soon as the tool that made it returns.
            if ($event instanceof ToolResult && $session->draft_lock_version !== $lastBroadcastLockVersion) {
                $lastBroadcastLockVersion = $session->draft_lock_version;

                $live->send($this->activity($session, 'draft', [
                    'draft_lock_version' => $session->draft_lock_version,
                    'label' => $session->draftVersions()->latest()->latest('id')->value('label'),
                ]));
            }
        }

        $live->flush();
    }

    /**
     * Names a still-untitled session after its first message. Best-effort:
     * a failure here leaves the default title rather than failing a turn
     * that otherwise succeeded.
     *
     * @return array<string, mixed>|null The title call's usage, to be charged with the turn.
     */
    /**
     * @param  array<string, string>|null  $provider
     */
    private function autoTitle(WorkflowBuilderSession $session, WorkflowBuilderMessage $userMessage, ?array $provider): ?array
    {
        if ($session->title !== WorkflowBuilderSession::DEFAULT_TITLE) {
            return null;
        }

        try {
            $result = TimedPrompt::run(new WorkflowBuilderTitleAgent, Str::limit($userMessage->content, 2000), provider: $provider);

            $title = trim((string) ($result->submission(SubmitWorkflowTitleTool::NAME)['title'] ?? ''));
        } catch (Throwable $exception) {
            report($exception);

            return null;
        }

        if ($title !== '') {
            $session->forceFill(['title' => Str::limit($title, 80, '')])->save();
        }

        return $result->usage;
    }

    /**
     * @param  array{nodes: array<int, array<string, mixed>>, edges: array<int, array<string, mixed>>}|null  $graphBefore
     */
    private function markFailed(WorkflowBuilderSession $session, WorkflowBuilderMessage $reply, ?array $graphBefore, LiveStream $live): void
    {
        $session->refresh();

        $reply->update([
            'processing_status' => BuilderMessageStatus::Failed,
            'error_message' => self::FAILURE_MESSAGE,
            'actions' => $graphBefore !== null ? DraftDiff::between($graphBefore, $session->currentGraph()) : $reply->actions,
        ]);

        $live->send($this->activity($session, 'status', [
            'status' => BuilderMessageStatus::Failed->value,
            'error_message' => self::FAILURE_MESSAGE,
            'draft_lock_version' => $session->draft_lock_version,
        ]));
        $live->finish();
    }

    /**
     * The reply's live stream, opened (or resumed, when a crashed turn is
     * failed from `failed()`) under `streamId()`. Text chunks are held to
     * what `WorkflowBuilderActivity` sends uncut.
     */
    private function openStream(WorkflowBuilderSession $session): LiveStream
    {
        return LiveStream::open(
            self::streamId($this->assistantMessageId),
            text: fn (string $chunk): WorkflowBuilderActivity => $this->activity($session, 'delta', ['delta' => $chunk]),
            chunkBytes: WorkflowBuilderActivity::STRING_LIMIT,
        );
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function activity(WorkflowBuilderSession $session, string $type, array $payload): WorkflowBuilderActivity
    {
        return new WorkflowBuilderActivity($session, $this->assistantMessageId, $type, $payload);
    }
}
