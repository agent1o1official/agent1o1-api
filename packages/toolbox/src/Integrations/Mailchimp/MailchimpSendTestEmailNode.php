<?php

namespace Agent1o1\Toolbox\Integrations\Mailchimp;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Send Test Email', 'Sends a draft campaign to some addresses to check it.', ActionEffect::External)]
class MailchimpSendTestEmailNode extends AbstractMailchimpNode
{
    protected function configFields(): array
    {
        return [
            'campaign_id' => Field::required($this->campaignField()),
            'emails' => Field::required(Field::list('Send to', 'Up to 5 addresses.', 'me@acme.com')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->campaignId($config);
        $emails = array_map(fn (string $email): string => $this->email(['e' => $email], 'e'), $this->csv($config['emails'] ?? null));

        if ($emails === [] || count($emails) > 5) {
            throw new InvalidArgumentException('Send a test to between 1 and 5 addresses.');
        }

        $this->mailchimp($run, $config, 'POST', "/campaigns/{$id}/actions/test", ['test_emails' => $emails, 'send_type' => 'html']);

        return ['sent' => true, 'campaign_id' => $id, 'emails' => $emails];
    }
}
