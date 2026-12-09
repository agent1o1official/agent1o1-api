<?php

namespace Agent1o1\Toolbox\Integrations\Outlook;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Event', 'Creates a calendar event and invites any attendees.', ActionEffect::External)]
class OutlookCreateEventNode extends AbstractOutlookNode
{
    protected function configFields(): array
    {
        return [
            'subject' => Field::required(Field::text('Title', null, 'Team sync')),
            'body' => Field::textarea('Description'),
            'start_at' => Field::required(Field::datetime('Starts at')),
            'end_at' => Field::required(Field::datetime('Ends at')),
            'attendees' => Field::emails('Attendees'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->post($run, '/me/events', $config, [
            'subject' => $config['subject'],
            'body' => ['contentType' => 'Text', 'content' => $config['body'] ?? ''],
            'start' => ['dateTime' => now()->parse((string) $config['start_at'])->utc()->format('Y-m-d\\TH:i:s'), 'timeZone' => 'UTC'],
            'end' => ['dateTime' => now()->parse((string) $config['end_at'])->utc()->format('Y-m-d\\TH:i:s'), 'timeZone' => 'UTC'],
            'attendees' => array_map(fn (array $recipient): array => [...$recipient, 'type' => 'required'], $this->recipients($config['attendees'] ?? null)),
        ]);
    }
}
