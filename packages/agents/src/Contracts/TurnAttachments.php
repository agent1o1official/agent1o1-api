<?php

namespace Agent1o1\Agents\Contracts;

use Agent1o1\Agents\Models\AgentMessage;
use Agent1o1\Agents\Models\AgentSession;
use Agent1o1\Toolbox\Runs\Run;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Laravel\Ai\Files\Document;
use Laravel\Ai\Files\Image;

/**
 * The files a member attaches to a chat message. They are stored as the
 * app's artifacts, which the agent reads as prompt attachments.
 */
interface TurnAttachments
{
    /**
     * Stores the files attached to a message and returns their ids.
     *
     * @param  array<int, UploadedFile>  $files
     * @return list<string>
     */
    public function store(AgentSession $session, Run $run, AgentMessage $message, array $files): array;

    /**
     * The stored attachments with these ids, as the model reads them.
     *
     * @param  array<int, string>  $ids
     * @return list<Image|Document>
     */
    public function forPrompt(array $ids): array;

    /**
     * Loads these earlier messages' attachments in one query, ahead of
     * `forMessage()` and `tokensFor()` for each.
     *
     * @param  Collection<int, AgentMessage>  $messages
     */
    public function preload(Collection $messages): void;

    /**
     * An earlier message's attachments, as the model reads them, for replaying
     * the conversation.
     *
     * @return list<Image|Document>
     */
    public function forMessage(AgentMessage $message): array;

    /**
     * Roughly how many tokens an earlier message's attachments take up.
     */
    public function tokensFor(AgentMessage $message): int;

    /**
     * The names of the files attached in this run of the conversation,
     * separated by commas.
     */
    public function names(string $runId, string $sessionId): string;
}
