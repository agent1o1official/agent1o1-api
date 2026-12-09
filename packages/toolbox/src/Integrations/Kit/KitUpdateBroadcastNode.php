<?php

namespace Agent1o1\Toolbox\Integrations\Kit;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Update Broadcast', 'Changes a broadcast that has not been sent yet.', ActionEffect::External)]
class KitUpdateBroadcastNode extends AbstractKitNode
{
    protected function configFields(): array
    {
        return [
            'broadcast_id' => Field::required(Field::text('Broadcast id', null, '123')),
            'subject' => Field::required(Field::text('Subject', null, 'March news')),
            'content' => Field::required(Field::textarea('Content (HTML)', 'The email body. Kit adds the unsubscribe link.')),
            'preview_text' => Field::advanced(Field::text('Preview text')),
            'description' => Field::advanced(Field::text('Internal description')),
            'send_at' => Field::datetime('Send at', 'Leave empty to keep it as a draft.'),
            'tag_ids' => Field::advanced(Field::list('Only send to people with these tag ids', 'Leave empty to send to all subscribers.', '123')),
            'public' => Field::advanced(Field::boolean('Publish on your Kit page')),
            'email_template_id' => Field::advanced(Field::dynamic('Template', 'kit.templates', null, 'Default', type: 'integer')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->numericId($config, 'broadcast_id', 'The broadcast id');

        return $this->shapeBroadcast((array) data_get((array) $this->kit($run, $config, 'PUT', "/broadcasts/{$id}", $this->broadcastBody($config)), 'broadcast', []));
    }
}
