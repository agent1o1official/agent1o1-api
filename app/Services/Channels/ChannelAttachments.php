<?php

namespace App\Services\Channels;

use App\Contracts\Channels\ChannelAdapter;
use App\Contracts\Channels\DownloadsFiles;
use App\Services\Assistant\Runtime\VoiceInput;
use Illuminate\Http\UploadedFile;
use Throwable;

/**
 * Turns the files sent with a channel message into the turn's attachments,
 * held to the same rules as files attached in the app (`artifacts.php`):
 * how many, how big, and only types the models read (images, PDFs, text).
 * Mime types are told from the bytes, never taken from the channel. Files
 * that can't be used are named, so the agent can say so.
 *
 * Voice messages and other audio are transcribed (`VoiceInput`) and handed
 * on as text, as models don't read audio. This runs only for a member the
 * message was accepted from, so strangers can't spend transcriptions.
 */
class ChannelAttachments
{
    public function __construct(private readonly VoiceInput $voice) {}

    /**
     * How long a message's files may take to fetch in all; what's left
     * after that is skipped, so slow files can't run the job out of time
     * and lose the message with them.
     */
    private const int DOWNLOAD_SECONDS = 30;

    /**
     * @return array{files: list<UploadedFile>, skipped: list<string>, transcripts: list<string>}
     */
    public function collect(InboundMessage $message, ChannelAdapter $adapter): array
    {
        if ($message->files === []) {
            return ['files' => [], 'skipped' => [], 'transcripts' => []];
        }

        $maxFiles = (int) config('artifacts.message_attachments.max_files');
        $maxBytes = (int) config('artifacts.max_upload_kilobytes') * 1024;
        $files = [];
        $skipped = [];
        $transcripts = [];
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

            if ($this->isAudio($mimeType, $file) && strlen($bytes) <= $maxBytes) {
                $transcript = $this->transcribe($bytes, $file->name, $mimeType);

                if ($transcript === null) {
                    $skipped[] = $file->name;
                } else {
                    $transcripts[] = $transcript;
                }

                continue;
            }

            if (strlen($bytes) > $maxBytes || ! $this->readable($mimeType)) {
                $skipped[] = $file->name;

                continue;
            }

            $path = tempnam(sys_get_temp_dir(), 'channel-file-');
            file_put_contents($path, $bytes);

            $files[] = new UploadedFile($path, $this->safeName($file->name), $mimeType, null, true);
        }

        return ['files' => $files, 'skipped' => $skipped, 'transcripts' => $transcripts];
    }

    /**
     * Audio by its bytes; a voice note's Ogg container can read as
     * `application/ogg`, so the channel's own word is taken for that one.
     */
    private function isAudio(string $mimeType, ChannelFile $file): bool
    {
        return str_starts_with($mimeType, 'audio/')
            || ($mimeType === 'application/ogg' && str_starts_with((string) $file->mimeType, 'audio/'));
    }

    /**
     * The words in a voice message, or null when transcription isn't set
     * up, failed, or heard nothing.
     */
    private function transcribe(string $bytes, string $name, string $mimeType): ?string
    {
        if (! $this->voice->isAvailable()) {
            return null;
        }

        $path = tempnam(sys_get_temp_dir(), 'channel-voice-');
        file_put_contents($path, $bytes);

        try {
            $text = $this->voice->transcribe(new UploadedFile($path, $this->safeName($name), $mimeType, null, true));
        } catch (Throwable $e) {
            report($e);

            return null;
        } finally {
            @unlink($path);
        }

        return $text === '' ? null : $text;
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
