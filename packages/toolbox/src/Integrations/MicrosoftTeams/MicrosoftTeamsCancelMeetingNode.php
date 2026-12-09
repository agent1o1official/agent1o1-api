<?php

namespace Agent1o1\Toolbox\Integrations\MicrosoftTeams;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Cancel Meeting', 'Cancels a meeting you organise and sends the attendees a cancellation with your note.', ActionEffect::Destructive)]
class MicrosoftTeamsCancelMeetingNode extends AbstractMicrosoftTeamsNode
{
    protected function configFields(): array
    {
        return [
            'meeting_id' => Field::required(Field::text('Meeting ID', 'From Create Meeting or List Meetings.')),
            'comment' => Field::textarea('Note to attendees', 'Sent with the cancellation.'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->eventId($config);
        $comment = trim((string) ($config['comment'] ?? ''));

        $this->microsoftTeamsClient($run, $config)->post("/me/events/{$id}/cancel", ['comment' => mb_substr($comment, 0, 5000)]);

        return ['meeting_id' => rawurldecode($id), 'cancelled' => true];
    }

    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'meeting_id' => ['title' => 'Meeting ID', 'description' => 'The meeting cancelled.'],
                'cancelled' => ['title' => 'Cancelled', 'description' => 'True when it was cancelled.'],
            ],
        ];
    }
}
