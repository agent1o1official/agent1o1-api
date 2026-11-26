<?php

namespace App\Services\Channels;

use App\Contracts\Channels\ChannelAdapter;
use App\Contracts\Channels\DownloadsFiles;
use Illuminate\Http\UploadedFile;
use Throwable;

/**
 * Turns the files sent with a channel message into the turn's attachments,
 * held to the same rules as files attached in the app (`artifacts.php`):
 * how many, how big, and only types the models read (images, PDFs, text).
 * Mime types are told from the bytes, never taken from the channel. Files
 * that can't be used are named, so the agent can say so.
 */
class ChannelAttachments
{
    /**
     * How long a message's files may take to fetch in all; what's left
     * after that is skipped, so slow files can't run the job out of time
     * and lose the message with them.
     */
    private const int DOWNLOAD_SECONDS = 30;

    /**
     * @return array{files: list<UploadedFile>, skipped: list<string>}
     */
    public function collect(InboundMessage $message, ChannelAdapter $adapter): array
    {
        if ($message->files === []) {
            return ['files' => [], 'skipped' => []];
        }

        $maxFiles = (int) config('artifacts.message_attachments.max_files');
        $maxBytes = (int) config('artifacts.max_upload_kilobytes') * 1024;
        $files = [];
        $skipped = [];
        $deadline = microtime(true) + self::DOWNLOAD_SECONDS;

        foreach ($message->files as $index => $file) {
            $canFetch = $file->content !== null || ($adapter instanceof DownloadsFiles && microtime(true) < $deadline);

            if (! $canFetch || $index >= $maxFiles || ($file->size !== null && $file->size > $maxBytes)) {
                $skipped[] = $file->name;

                continue;
            }

            try {
                $bytes = $file->content ?? ($adapter instanceof DownloadsFiles ? $adapter->download($message->connection, $file) : '');
            } catch (Throwable $e) {
                report($e);
                $skipped[] = $file->name;

                continue;
            }

            $mimeType = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes) ?: 'application/octet-stream';

            if (strlen($bytes) > $maxBytes || ! $this->readable($mimeType)) {
                $skipped[] = $file->name;

                continue;
            }

            $path = tempnam(sys_get_temp_dir(), 'channel-file-');
            file_put_contents($path, $bytes);

            $files[] = new UploadedFile($path, $this->safeName($file->name), $mimeType, null, true);
        }

        return ['files' => $files, 'skipped' => $skipped];
    }

    private function readable(string $mimeType): bool
    {
        return in_array($mimeType, [
            ...config('artifacts.message_attachments.image_mime_types'),
            ...config('artifacts.message_attachments.document_mime_types'),
            ...config('artifacts.message_attachments.text_mime_types'),
        ], true);
    }

    private function safeName(string $name): string
    {
        $name = trim(basename(str_replace('\\', '/', $name)));

        return $name === '' ? 'file' : mb_substr($name, 0, 200);
    }

    /**
     * Removes the downloaded copies once the turn has stored them (or won't).
     *
     * @param  list<UploadedFile>  $files
     */
    public function discard(array $files): void
    {
        foreach ($files as $file) {
            @unlink($file->getPathname());
        }
    }
}
