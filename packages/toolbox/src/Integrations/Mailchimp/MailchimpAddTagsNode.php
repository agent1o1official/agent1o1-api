<?php

namespace Agent1o1\Toolbox\Integrations\Mailchimp;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Add Tags to Member', 'Puts tags on a person (the tags are created if new).', ActionEffect::Write)]
class MailchimpAddTagsNode extends AbstractMailchimpNode
{
    protected function configFields(): array
    {
        return [
            'list_id' => Field::required($this->audienceField()),
            'email' => Field::required(Field::text('Email', null, 'ada@example.com')),
            'tags' => Field::required(Field::list('Tags', 'One or more tag names.', 'customer')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $tags = $this->csv($config['tags'] ?? null);

        if ($tags === []) {
            throw new InvalidArgumentException('Give at least one tag.');
        }

        $this->mailchimp($run, $config, 'POST', $this->memberPath($config).'/tags', ['tags' => array_map(fn (string $tag): array => ['name' => $tag, 'status' => 'active'], $tags)]);

        return ['tagged' => true, 'email' => $this->email($config), 'tags' => $tags];
    }
}
