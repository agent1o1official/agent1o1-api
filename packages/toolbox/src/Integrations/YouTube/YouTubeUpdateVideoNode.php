<?php

namespace Agent1o1\Toolbox\Integrations\YouTube;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use RuntimeException;

#[Node('Update Video', 'Changes a video\'s title, description, tags or visibility. Anything left empty stays as it is.', ActionEffect::Write)]
class YouTubeUpdateVideoNode extends AbstractYouTubeNode
{
    protected function configFields(): array
    {
        return [
            'video_id' => Field::required(Field::text('Video ID or link', 'A video on the connected account\'s channel.', 'dQw4w9WgXcQ')),
            'title' => Field::text('New title'),
            'description' => Field::textarea('New description'),
            'tags' => Field::list('Tags', 'Replaces the video\'s tags. Leave empty to keep them.', 'tutorial'),
            'privacy' => $this->privacyField(null, 'Leave empty to keep the current visibility.'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->videoIdFromLink((string) $config['video_id']);

        $existing = $this->youTubeClient($run, $config)->get('/videos', ['part' => 'snippet,status', 'id' => $id])['items'][0] ?? null;

        if (! is_array($existing)) {
            throw new RuntimeException("YouTube: no video found with the ID \"{$id}\".");
        }

        // videos.update resets every writable field it is not sent, so the current
        // values go back with the change.
        $snippet = array_intersect_key((array) $existing['snippet'], array_flip(['title', 'description', 'tags', 'categoryId', 'defaultLanguage']));
        $status = array_intersect_key((array) ($existing['status'] ?? []), array_flip(['privacyStatus', 'embeddable', 'license', 'publicStatsViewable', 'selfDeclaredMadeForKids']));

        $title = trim((string) ($config['title'] ?? ''));
        $description = trim((string) ($config['description'] ?? ''));
        $tags = array_values(array_filter(array_map('trim', array_map('strval', (array) ($config['tags'] ?? [])))));
        $privacy = trim((string) ($config['privacy'] ?? ''));

        if ($title !== '') {
            $snippet['title'] = $title;
        }

        if ($description !== '') {
            $snippet['description'] = $description;
        }

        if ($tags !== []) {
            $snippet['tags'] = $tags;
        }

        if ($privacy !== '') {
            $status['privacyStatus'] = $privacy;
        }

        return $this->video($this->youTubeClient($run, $config)->put('/videos?part=snippet,status', ['id' => $id, 'snippet' => $snippet, 'status' => $status]));
    }
}
