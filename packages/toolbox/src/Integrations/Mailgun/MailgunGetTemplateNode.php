<?php

namespace Agent1o1\Toolbox\Integrations\Mailgun;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Template', 'Reads a stored template with its active version.', ActionEffect::Read)]
class MailgunGetTemplateNode extends AbstractMailgunNode
{
    protected function configFields(): array
    {
        return [
            'template' => Field::required(Field::dynamic('Template', 'mailgun.templates', null, 'welcome', allowCustom: true)),
            'domain' => Field::advanced(Field::text('Domain', 'Another domain of the account. Empty uses the connection\'s.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $domain = $this->domain($run, $config);
        $found = (array) $this->mailgun($run, $config, 'GET', "/v3/{$domain}/templates/".rawurlencode($this->requiredString($config, 'template', 'The template')), query: ['active' => 'yes']);
        $template = (array) ($found['template'] ?? []);

        return ['name' => $template['name'] ?? null, 'description' => $template['description'] ?? null, 'created_at' => $template['createdAt'] ?? null, 'version' => data_get($template, 'version.tag'), 'engine' => data_get($template, 'version.engine'), 'html' => data_get($template, 'version.template')];
    }
}
