<?php

namespace Agent1o1\Toolbox\Integrations\Email;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;
use Throwable;

#[Node('Send to Many', 'Sends the same email separately to each address in a list, so recipients never see each other. Reports who it reached and who it could not.', ActionEffect::External)]
class EmailSendToManyNode extends AbstractEmailNode
{
    /**
     * More than this in one step is a campaign, not a flow step.
     */
    private const int MAX_RECIPIENTS = 100;

    public function configSchema(): array
    {
        return [
            'type' => 'object',
            'required' => ['recipients', 'subject', 'body'],
            'properties' => [
                ...$this->credentialFields(),
                'recipients' => Field::list('Recipients', 'One address each, up to '.self::MAX_RECIPIENTS.'. A list from an earlier step works.', 'name@example.com'),
                ...$this->messageFields(),
                'stop_on_error' => Field::advanced(Field::boolean('Stop at the first failure', 'Fail the step at the first address the server refuses, instead of carrying on with the rest.')),
            ],
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $recipients = $this->addresses($config['recipients'] ?? null, 'Recipients');

        if ($recipients === []) {
            throw new InvalidArgumentException('At least one recipient is required.');
        }

        if (count($recipients) > self::MAX_RECIPIENTS) {
            throw new InvalidArgumentException('At most '.self::MAX_RECIPIENTS.' recipients can be emailed in one step. Split the list.');
        }

        $account = $this->resolveCredentialData($run, $config);
        $stopOnError = filter_var($config['stop_on_error'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $sent = [];
        $failed = [];

        foreach ($recipients as $recipient) {
            try {
                // Cc and Bcc would put every recipient on every copy: they are single-send settings.
                $message = $this->buildMessage([...$config, 'cc' => null, 'bcc' => null], $account, [$recipient]);
                $this->deliver($account, $message);
                $sent[] = $recipient;
            } catch (Throwable $e) {
                if ($stopOnError) {
                    throw $e;
                }

                $failed[] = ['email' => $recipient, 'error' => $e->getMessage()];
            }
        }

        return ['sent' => $sent, 'sent_count' => count($sent), 'failed' => $failed, 'failed_count' => count($failed)];
    }
}
