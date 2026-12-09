<?php

namespace App\Nodes\Integrations\YouTube;

use Agent1o1\Toolbox\Http\Safety\EndpointUrlGuard;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use App\Integrations\YouTube\YouTubeUploadClient;
use InvalidArgumentException;

#[Node('Upload Video', 'Uploads a video from a link to the connected account\'s channel. Costs 1,600 of your daily YouTube quota units. Videos from API projects Google has not audited stay private.', ActionEffect::Write)]
class YouTubeUploadVideoNode extends AbstractYouTubeNode
{
    private const int MAX_BYTES = 500 * 1024 * 1024;

    protected function configFields(): array
    {
        return [
            'video_url' => Field::required(Field::text('Video file link', 'A public https link to the video file (up to 500 MB).', 'https://example.com/video.mp4')),
            'title' => Field::required(Field::text('Title', null, 'Launch day recap')),
            'description' => Field::textarea('Description'),
            'tags' => Field::list('Tags', null, 'tutorial'),
            'privacy' => $this->privacyField('private'),
            'made_for_kids' => Field::boolean('Made for kids', 'YouTube requires you to say whether the video is made for children.'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $url = trim((string) $config['video_url']);

        if (! preg_match('#^https?://#i', $url) || ($problem = app(EndpointUrlGuard::class)->problem($url)) !== null) {
            throw new InvalidArgumentException('YouTube: '.($problem ?? 'the video link must start with https://.'));
        }

        $path = tempnam(sys_get_temp_dir(), 'yt-upload-');

        try {
            $download = YouTubeUploadClient::fetchSource($url, $path);

            if ($download->failed()) {
                throw new InvalidArgumentException("YouTube: could not download the video (HTTP {$download->status()}).");
            }

            $size = (int) filesize($path);

            if ($size === 0 || $size > self::MAX_BYTES) {
                throw new InvalidArgumentException('YouTube: the video file is empty or over the '.(self::MAX_BYTES / 1024 / 1024).' MB limit.');
            }

            $type = explode(';', (string) $download->header('Content-Type'))[0];
            $type = str_starts_with($type, 'video/') ? $type : 'video/*';

            $tags = array_values(array_filter(array_map('trim', array_map('strval', (array) ($config['tags'] ?? [])))));
            $client = YouTubeUploadClient::withToken($this->resolveAccessToken($run, $config));

            $location = $client->startUpload([
                'snippet' => array_filter([
                    'title' => $config['title'],
                    'description' => trim((string) ($config['description'] ?? '')) ?: null,
                    'tags' => $tags ?: null,
                ]),
                'status' => [
                    'privacyStatus' => $config['privacy'] ?? 'private',
                    'selfDeclaredMadeForKids' => (bool) ($config['made_for_kids'] ?? false),
                ],
            ], $type, $size);

            return $this->video($client->uploadFile($location, $path, $type));
        } finally {
            @unlink($path);
        }
    }
}
