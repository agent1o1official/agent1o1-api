<?php

namespace App\Services\Channels;

use Agent1o1\Agents\Actions\CreateAgentSessionAction;
use App\Models\Channels\ChannelConversation;
use App\Models\Channels\ChannelDeployment;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Starts the agent conversation for a new thread, or keeps an existing one
 * current. A thread is one conversation: two messages starting the same
 * thread at once still end up in one (the unique thread key decides).
 */
class ChannelConversations
{
    public const int TITLE_CHARS = 80;

    public function __construct(private readonly CreateAgentSessionAction $createSession) {}

    public function open(ChannelDeployment $deployment, InboundMessage $message, User $user): ChannelConversation
    {
        try {
            return DB::transaction(function () use ($deployment, $message, $user): ChannelConversation {
                $session = $this->createSession->execute($deployment->agent, $user, $this->title($message->text));
                $session->forceFill(['origin' => $message->channel])->save();

                return ChannelConversation::query()->create([
                    'workspace_id' => $deployment->workspace_id,
                    'deployment_id' => $deployment->id,
                    'agent_session_id' => $session->id,
                    'channel' => $message->channel,
                    'connection_type' => $message->connection->getMorphClass(),
                    'connection_id' => $message->connection->getKey(),
                    'thread_key' => $message->threadKey,
                    'context' => $message->context,
                    'last_inbound_at' => now(),
                ]);
            });
        } catch (UniqueConstraintViolationException) {
            return ChannelConversation::query()
                ->onConnection($message->connection)
                ->where('thread_key', $message->threadKey)
                ->sole();
        }
    }

    /**
     * The first line of the message (an email's subject), as the
     * conversation's title.
     */
    private function title(string $text): string
    {
        $firstLine = trim((string) strtok(trim($text), "\n"));

        return Str::limit((string) preg_replace('/^Subject:\s*/i', '', $firstLine), self::TITLE_CHARS);
    }

    /**
     * Records the new message on the conversation. The turn acts for whoever
     * wrote it (their memories, their personal connections), so the
     * conversation's person follows the latest sender in a shared thread.
     */
    public function touch(ChannelConversation $conversation, InboundMessage $message, User $user): void
    {
        $conversation->forceFill([
            'context' => [...($conversation->context ?? []), ...$message->context],
            'last_inbound_at' => now(),
        ])->save();

        $session = $conversation->session;

        if ($session->user_id !== $user->id) {
            $session->forceFill(['user_id' => $user->id])->save();
        }
    }
}
