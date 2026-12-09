<?php

namespace Agent1o1\Toolbox\Integrations\Kit;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Tag Subscriber', 'Puts a tag on a subscriber, adding them to Kit first if the email is new.', ActionEffect::Write)]
class KitTagSubscriberNode extends AbstractKitNode
{
    protected function configFields(): array
    {
        return [
            'tag_id' => Field::required($this->tagField()),
            'subscriber' => Field::required(Field::text('Subscriber', 'Their email address or Kit id.', 'ada@example.com')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $tag = $this->numericId($config, 'tag_id', 'The tag');
        $value = trim((string) ($config['subscriber'] ?? ''));

        // An email goes straight in (Kit makes the subscriber if needed); an id is tagged as it is.
        if (ctype_digit($value)) {
            $this->kit($run, $config, 'POST', "/tags/{$tag}/subscribers/{$value}");
        } else {
            $this->kit($run, $config, 'POST', "/tags/{$tag}/subscribers", ['email_address' => $this->email($config, 'subscriber')]);
        }

        return ['tagged' => true, 'tag_id' => $tag, 'subscriber' => $value];
    }
}
