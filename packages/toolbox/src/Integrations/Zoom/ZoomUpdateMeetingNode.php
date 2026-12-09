<?php

namespace Agent1o1\Toolbox\Integrations\Zoom;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Update Meeting', 'Changes a meeting’s topic, time, length or agenda. Only what you fill in changes; the join link stays the same.', ActionEffect::Write)]
class ZoomUpdateMeetingNode extends AbstractZoomNode
{
    protected function configFields(): array
    {
        return [
            'meeting_id' => Field::required(Field::text('Meeting ID', null, '85012345678')),
            'topic' => Field::text('New topic'),
            'start_at' => Field::datetime('New start time'),
            'timezone' => Field::text('Timezone', 'How to read the new start time. Defaults to UTC.', 'Europe/London'),
            'duration' => Field::integer('New length (minutes)', null, null, 1, 1440),
            'agenda' => Field::textarea('New agenda'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->meetingId($config);

        $changes = array_filter([
            'topic' => filled($config['topic'] ?? null) ? mb_substr(trim((string) $config['topic']), 0, 200) : null,
            'start_time' => filled($config['start_at'] ?? null) ? $this->utc($config['start_at'], $config['timezone'] ?? null, 'The new start time')->format('Y-m-d\TH:i:s\Z') : null,
            'timezone' => filled($config['start_at'] ?? null) ? 'UTC' : null,
            'duration' => filled($config['duration'] ?? null) ? $this->minutes($config['duration']) : null,
            'agenda' => filled($config['agenda'] ?? null) ? mb_substr(trim((string) $config['agenda']), 0, 2000) : null,
        ], fn (mixed $value): bool => $value !== null);

        if ($changes === []) {
            throw new InvalidArgumentException('Fill in at least one thing to change.');
        }

        $this->zoomClient($run, $config)->patch("/meetings/{$id}", $changes);

        // Zoom answers an update with no body, so read it back.
        return $this->shapeMeeting($this->zoomClient($run, $config)->get("/meetings/{$id}"));
    }
}
