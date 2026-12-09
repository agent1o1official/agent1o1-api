<?php

namespace Agent1o1\Toolbox\Integrations\Postmark;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Template', 'Reads a template: its subject and bodies, and the values it expects.', ActionEffect::Read)]
class PostmarkGetTemplateNode extends AbstractPostmarkNode
{
    protected function configFields(): array
    {
        return [
            'template' => Field::required(Field::dynamic('Template', 'postmark.templates', null, 'welcome', allowCustom: true)),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $template = (array) $this->postmark($run, $config, 'GET', '/templates/'.$this->pathPart($config, 'template', 'The template'));

        return ['id' => $template['TemplateId'] ?? null, 'name' => $template['Name'] ?? null, 'alias' => $template['Alias'] ?? null, 'subject' => $template['Subject'] ?? null, 'html' => $template['HtmlBody'] ?? null, 'text' => $template['TextBody'] ?? null, 'type' => $template['TemplateType'] ?? null, 'active' => $template['Active'] ?? null, 'associated_server_id' => $template['AssociatedServerId'] ?? null];
    }
}
