<?php

namespace Agent1o1\Toolbox\Integrations\YouTube;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use RuntimeException;

#[Node('Get Captions', 'Reads the captions (transcript) of one of your own videos. YouTube only gives captions to the video\'s owner. Costs about 250 quota units.', ActionEffect::Read)]
class YouTubeGetCaptionsNode extends AbstractYouTubeNode
{
    protected function configFields(): array
    {
        return [
            'video_id' => Field::required(Field::text('Video ID or link', 'A video on the connected account\'s channel.', 'dQw4w9WgXcQ')),
            'language' => Field::text('Language', 'A language code such as en. Leave empty to use the first caption track.', 'en'),
            'format' => Field::select('Format', ['srt' => 'SubRip (.srt)', 'vtt' => 'WebVTT (.vtt)'], null, 'srt'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $videoId = $this->videoIdFromLink((string) $config['video_id']);
        $language = strtolower(trim((string) ($config['language'] ?? '')));

        $tracks = (array) ($this->youTubeClient($run, $config)->get('/captions', ['part' => 'snippet', 'videoId' => $videoId])['items'] ?? []);

        $track = collect($tracks)->first(fn (array $item): bool => $language === '' || strtolower((string) ($item['snippet']['language'] ?? '')) === $language);

        if (! is_array($track)) {
            throw new RuntimeException("YouTube: no captions found for the video \"{$videoId}\"".($language !== '' ? " in \"{$language}\"" : '').'.');
        }

        $format = $config['format'] ?? 'srt';

        return [
            'video_id' => $videoId,
            'caption_id' => $track['id'],
            'language' => $track['snippet']['language'] ?? null,
            'format' => $format,
            'captions' => $this->youTubeClient($run, $config)->text('/captions/'.rawurlencode((string) $track['id']), ['tfmt' => $format]),
        ];
    }
}
