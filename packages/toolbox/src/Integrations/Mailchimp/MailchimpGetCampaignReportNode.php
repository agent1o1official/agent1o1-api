<?php

namespace Agent1o1\Toolbox\Integrations\Mailchimp;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Campaign Report', 'Gets how a sent campaign did: opens, clicks, bounces, unsubscribes and revenue.', ActionEffect::Read)]
class MailchimpGetCampaignReportNode extends AbstractMailchimpNode
{
    protected function configFields(): array
    {
        return [
            'campaign_id' => Field::required($this->campaignField('A sent campaign.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $report = (array) $this->mailchimp($run, $config, 'GET', '/reports/'.$this->campaignId($config));

        return [
            'campaign_id' => $report['id'] ?? null,
            'title' => $report['campaign_title'] ?? null,
            'subject' => $report['subject_line'] ?? null,
            'emails_sent' => $report['emails_sent'] ?? null,
            'opens' => data_get($report, 'opens.opens_total'),
            'unique_opens' => data_get($report, 'opens.unique_opens'),
            'open_rate' => data_get($report, 'opens.open_rate'),
            'clicks' => data_get($report, 'clicks.clicks_total'),
            'unique_clicks' => data_get($report, 'clicks.unique_clicks'),
            'click_rate' => data_get($report, 'clicks.click_rate'),
            'hard_bounces' => data_get($report, 'bounces.hard_bounces'),
            'soft_bounces' => data_get($report, 'bounces.soft_bounces'),
            'unsubscribed' => $report['unsubscribed'] ?? null,
            'abuse_reports' => $report['abuse_reports'] ?? null,
            'revenue' => data_get($report, 'ecommerce.total_revenue'),
            'send_time' => $report['send_time'] ?? null,
        ];
    }
}
