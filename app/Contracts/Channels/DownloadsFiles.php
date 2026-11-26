<?php

namespace App\Contracts\Channels;

use App\Services\Channels\ChannelApiException;
use App\Services\Channels\ChannelFile;
use Illuminate\Database\Eloquent\Model;

/**
 * A channel adapter that can fetch the files people send with a message,
 * so the agent gets them as attachments.
 */
interface DownloadsFiles
{
    /**
     * The file's bytes.
     *
     * @throws ChannelApiException when the channel won't hand it over
     */
    public function download(Model $connection, ChannelFile $file): string;
}
