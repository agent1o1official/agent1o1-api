<?php

namespace App\Services\Artifacts;

use Agent1o1\Toolbox\Runs\Run;
use App\Actions\Artifacts\StoreArtifactAction;
use App\Ai\Runtime\ContextBudget;
use App\Contracts\Agents\TurnAttachments;
use App\Models\Agents\AgentMessage;
use App\Models\Agents\AgentSession;
use App\Models\Artifacts\Artifact;
use App\Models\Runs\Run as AppRun;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * A chat message's attachments, kept as the app's artifacts: one group per
 * message, under the agent and the conversation, never searched.
 */
class AgentTurnAttachments implements TurnAttachments
{
    public function __construct(private readonly StoreArtifactAction $storeArtifact) {}

    public function store(AgentSession $session, Run $run, AgentMessage $message, array $files): array
    {
        return array_map(fn (UploadedFile $file): string => $this->storeArtifact->execute(
            workspace: $session->workspace,
            filename: $file->getClientOriginalName(),
            mimeType: $file->getMimeType() ?? 'application/octet-stream',
            contents: $file,
            agent: $session->agent,
            session: $session,
            run: AppRun::of($run),
            createdBy: $session->user_id,
            groupId: (string) Str::uuid(),
            message: $message,
            searchable: false,
        )->id, array_values($files));
    }

    public function forPrompt(array $ids): array
    {
        $ids = array_values($ids);

        // In the order they were attached.
        return Artifact::query()->whereKey($ids)->get()
            ->sortBy(fn (Artifact $artifact): int|false => array_search($artifact->id, $ids, true))
            ->map(fn (Artifact $artifact) => $artifact->toPromptAttachment())
            ->values()
            ->all();
    }

    public function forMessage(AgentMessage $message): array
    {
        return $message->attachments
            ->map(fn (Artifact $artifact) => $artifact->toPromptAttachment())
            ->values()
            ->all();
    }

    public function tokensFor(AgentMessage $message): int
    {
        return $message->attachments->sum(fn (Artifact $artifact): int => $this->tokens($artifact));
    }

    public function names(string $runId, string $sessionId): string
    {
        return Artifact::query()
            ->where('run_id', $runId)
            ->where('agent_session_id', $sessionId)
            ->pluck('filename')
            ->implode(',');
    }

    /**
     * An image costs about the same whatever its size; text costs its
     * length; other documents are estimated from their size.
     */
    private function tokens(Artifact $artifact): int
    {
        $config = config('artifacts.message_attachments');
        $bytes = max(0, (int) $artifact->size);

        return match (true) {
            in_array($artifact->mime_type, $config['image_mime_types'] ?? [], true) => ContextBudget::IMAGE_TOKENS,
            in_array($artifact->mime_type, $config['text_mime_types'] ?? [], true) => (int) ceil($bytes / ContextBudget::CHARS_PER_TOKEN),
            default => (int) ceil($bytes / ContextBudget::DOCUMENT_BYTES_PER_TOKEN),
        };
    }
}
