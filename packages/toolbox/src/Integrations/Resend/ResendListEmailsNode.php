<?php

namespace Agent1o1\Toolbox\Integrations\Resend;

use Agent1o1\Toolbox\Integrations\Concerns\ActsAsTrigger;
use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\SupportsTriggerMode;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use Illuminate\Support\Carbon;

#[Node('List Emails', 'Lists the latest emails sent, newest first, optionally only those whose latest event is delivered, bounced, opened, clicked... As a trigger it starts the flow for each email that reaches that event.', ActionEffect::Read)]
#[Trigger('Resend: Email event', 'Starts the flow when an email you sent is delivered, bounces, is opened, clicked or marked as spam (pick which). Instant, with a check every few minutes.', itemsPath: 'emails', newestFirst: true)]
class ResendListEmailsNode extends AbstractResendNode implements SupportsTriggerMode
{
    use ActsAsTrigger;

    protected function configFields(): array
    {
        return [
            'event' => Field::select('Latest event', ['any' => 'Any', 'delivered' => 'Delivered', 'delivery_delayed' => 'Delivery delayed', 'bounced' => 'Bounced', 'complained' => 'Marked as spam', 'opened' => 'Opened', 'clicked' => 'Clicked', 'failed' => 'Failed'], 'Only emails whose latest event is this.', 'any'),
            'created_after' => Field::advanced(Field::datetime('Sent after')),
            'limit' => Field::integer('Max results', null, 50, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $event = (string) ($config['event'] ?? 'any');
        $since = filled($config['created_after'] ?? null) ? Carbon::parse((string) $config['created_after'])->utc() : null;

        $emails = array_values(array_filter(
            $this->listAll($run, $config, '/emails', [], $this->limit($config, 50)),
            fn (array $email): bool => ($event === 'any' || ($email['last_event'] ?? null) === $event)
                && ($since === null || (isset($email['created_at']) && Carbon::parse($email['created_at'])->greaterThanOrEqualTo($since))),
        ));

        return ['emails' => array_map($this->shapeEmail(...), $emails), 'count' => count($emails)];
    }

    private const int TRIGGER_WINDOW_MINUTES = 360;

    /**
     * An email moving on (delivered, then opened) is a new event for the trigger that watches the new state.
     */
    public function triggerItemId(array $item): string
    {
        return ($item['id'] ?? '').':'.($item['status'] ?? '');
    }

    public function triggerReadConfig(array $config): array
    {
        return [...$config, 'created_after' => now()->subMinutes(self::TRIGGER_WINDOW_MINUTES)->toIso8601String(), 'limit' => 100];
    }
}
