<?php

namespace Agent1o1\Toolbox\Integrations\Mailchimp;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Campaign', 'Creates a regular email campaign (a draft) to an audience, optionally to a tag or segment. Set its content next, then send or schedule it.', ActionEffect::Write)]
class MailchimpCreateCampaignNode extends AbstractMailchimpNode
{
    protected function configFields(): array
    {
        return [
            'list_id' => Field::required($this->audienceField()),
            'subject' => Field::required(Field::text('Subject line', null, 'March news')),
            'preview_text' => Field::advanced(Field::text('Preview text', 'The line shown after the subject in the inbox.')),
            'title' => Field::text('Internal title', 'Only you see it. Defaults to the subject.'),
            'from_name' => Field::required(Field::text('From name', null, 'Acme')),
            'reply_to' => Field::required(Field::text('Reply-to email', null, 'hello@acme.com')),
            'segment_id' => Field::advanced(Field::dynamic('Only send to a segment or tag', 'mailchimp.segments', null, 'VIP customers', dependsOn: ['list_id'])),
            'template_id' => Field::advanced(Field::dynamic('Template', 'mailchimp.templates', null, 'Newsletter')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $subject = $this->requiredString($config, 'subject', 'The subject line');
        $segment = $config['segment_id'] ?? null;

        $campaign = (array) $this->mailchimp($run, $config, 'POST', '/campaigns', [
            'type' => 'regular',
            'recipients' => array_filter(['list_id' => $this->listId($config), 'segment_opts' => is_numeric($segment) ? ['saved_segment_id' => (int) $segment] : null], fn (mixed $value): bool => $value !== null),
            'settings' => array_filter([
                'subject_line' => $subject,
                'preview_text' => filled($config['preview_text'] ?? null) ? (string) $config['preview_text'] : null,
                'title' => filled($config['title'] ?? null) ? (string) $config['title'] : $subject,
                'from_name' => $this->requiredString($config, 'from_name', 'The From name'),
                'reply_to' => $this->email($config, 'reply_to'),
                'template_id' => is_numeric($config['template_id'] ?? null) ? (int) $config['template_id'] : null,
            ], fn (mixed $value): bool => $value !== null),
        ]);

        return $this->shapeCampaign($campaign);
    }
}
