<?php

namespace Agent1o1\Toolbox\Integrations\YouTube;

use Agent1o1\Toolbox\Http\Exceptions\ApiRequestFailed;
use Agent1o1\Toolbox\Http\Exceptions\ApiUnreachable;
use GuzzleHttp\Psr7\Utils;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * YouTube's resumable upload: a session is opened with the video's details,
 * then the file is sent to the address the session names. The requests ask
 * for no particular format, and errors name `/videos`.
 */
class YouTubeUploadClient extends YouTubeClient
{
    private const int UPLOAD_TIMEOUT_SECONDS = 1800;

    private const int FETCH_TIMEOUT_SECONDS = 600;

    protected function baseUrl(): string
    {
        return 'https://www.googleapis.com/upload/youtube/v3';
    }

    protected function acceptsJson(): bool
    {
        return false;
    }

    /**
     * Saves the file at a public link to `$path`, for uploading. The link is
     * the member's, not YouTube's, so it is fetched without the token.
     */
    public static function fetchSource(string $url, string $path): Response
    {
        return Http::timeout(self::FETCH_TIMEOUT_SECONDS)->sink($path)->get($url);
    }

    /**
     * Opens an upload session and returns the address to send the file to.
     *
     * @param  array<string, mixed>  $video  the video's `snippet` and `status`
     *
     * @throws ApiRequestFailed
     * @throws ApiUnreachable
     * @throws RuntimeException when YouTube names no upload address
     */
    public function startUpload(array $video, string $mimeType, int $size): string
    {
        $response = $this->send('POST', '/videos', ['uploadType' => 'resumable', 'part' => 'snippet,status'], $video, [
            'X-Upload-Content-Type' => $mimeType,
            'X-Upload-Content-Length' => (string) $size,
        ]);

        $location = (string) $this->ensureSuccessful($response, '/videos')->header('Location');

        if ($location === '') {
            throw new RuntimeException('YouTube API error [/videos]: no upload address came back.');
        }

        return $location;
    }

    /**
     * Sends the file to the session's address and returns the new video.
     *
     * @return array<string, mixed>
     *
     * @throws ApiRequestFailed
     * @throws ApiUnreachable
     */
    public function uploadFile(string $location, string $path, string $mimeType): array
    {
        // The stream owns the file handle and closes it when it is released.
        $response = $this->withTimeout(self::UPLOAD_TIMEOUT_SECONDS)
            ->sendBody('PUT', $location, Utils::streamFor(fopen($path, 'rb')), $mimeType);

        return (array) $this->ensureSuccessful($response, '/videos')->json();
    }
}
