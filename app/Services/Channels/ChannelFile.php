<?php

namespace App\Services\Channels;

/**
 * A file someone sent with a message: where the channel keeps it (`ref`: a
 * download URL or the channel's file id), and what it says it is. Fetched
 * only once the message goes to an agent (`DownloadsFiles`). Email carries
 * its attachments inline (`content`), which is never stored.
 */
final readonly class ChannelFile
{
    public function __construct(
        public string $ref,
        public string $name,
        public ?string $mimeType = null,
        public ?int $size = null,
        public ?string $content = null,
    ) {}

    /**
     * @param  array{ref: string, name: string, mime_type?: string|null, size?: int|null}  $file
     */
    public static function fromArray(array $file): self
    {
        return new self($file['ref'], $file['name'], $file['mime_type'] ?? null, isset($file['size']) ? (int) $file['size'] : null);
    }

    /**
     * Without inline content: what's recorded with the message.
     *
     * @return array{ref: string, name: string, mime_type: string|null, size: int|null}
     */
    public function toArray(): array
    {
        return ['ref' => $this->ref, 'name' => $this->name, 'mime_type' => $this->mimeType, 'size' => $this->size];
    }
}
