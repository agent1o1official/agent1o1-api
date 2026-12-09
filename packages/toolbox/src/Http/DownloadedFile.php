<?php

namespace Agent1o1\Toolbox\Http;

/**
 * A file fetched with `ApiClient::download()`.
 */
final readonly class DownloadedFile
{
    public function __construct(
        public string $content,
        public string $mimeType,
    ) {}

    public function size(): int
    {
        return strlen($this->content);
    }
}
