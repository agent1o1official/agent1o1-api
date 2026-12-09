<?php

namespace Agent1o1\Toolbox\Integrations\Mailchimp;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Set Campaign Content', 'Sets the body of a draft campaign from HTML (or plain text).', ActionEffect::Write)]
class MailchimpSetCampaignContentNode extends AbstractMailchimpNode
{
    protected function configFields(): array
    {
        return [
            'campaign_id' => Field::required($this->campaignField('The draft to fill in.')),
            'html' => Field::required(Field::textarea('HTML', 'The email body. Include *|UNSUB|* so people can unsubscribe.')),
            'plain_text' => Field::advanced(Field::textarea('Plain-text version', 'Optional. Mailchimp makes one from the HTML if empty.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->campaignId($config);
        $html = $this->requiredString($config, 'html', 'The HTML');

        $this->mailchimp($run, $config, 'PUT', "/campaigns/{$id}/content", ['html' => $html, 'plain_text' => filled($config['plain_text'] ?? null) ? (string) $config['plain_text'] : null]);

        return ['campaign_id' => $id, 'content_set' => true];
    }
}
