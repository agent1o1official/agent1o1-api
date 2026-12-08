<?php

namespace App\Contracts\Channels;

use App\Models\Artifacts\Artifact;
use App\Models\Channels\ChannelConversation;
use App\Services\Channels\ChannelApiException;

/**
 * A channel adapter that can post the files an agent made during a turn
 * (`Artifact`s it exported) into the conversation, after its reply.
 */
interface SendsFiles
{
    /**
     * Whether `$artifact` can be sent here (its size, its kind).
     */
    public function canSendFile(Artifact $artifact): bool;

    /**
     * Posts the file into the conversation; returns the channel's message id.
     *
     * @throws ChannelApiException when the channel refuses it
     */
    public function sendFile(ChannelConversation $conversation, Artifact $artifact, string $contents): string;
}
