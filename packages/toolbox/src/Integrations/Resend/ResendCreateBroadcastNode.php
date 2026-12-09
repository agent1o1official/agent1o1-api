<?php

namespace Agent1o1\Toolbox\Integrations\Resend;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Create Broadcast', 'Writes an email to a whole audience. Send it with Send Broadcast, or tick "Send now". Use {{{FIRST_NAME}}} and {{{RESEND_UNSUBSCRIBE_URL}}} in the message.', ActionEffect::External)]
class ResendCreateBroadcastNode extends AbstractResendNode
{
    protected function configFields(): array
    {
        return [
            'audience_id' => Field::required($this->audienceField()),
            'sender_email' => Field::required(Field::text('From address', 'On a domain you verified in Resend.', 'hello@acme.com')),
            'sender_name' => Field::advanced(Field::text('From name')),
            'subject' => Field::required(Field::text('Subject')),
            'html' => Field::textarea('Message (HTML)'),
            'text' => Field::textarea('Message (plain text)'),
            'name' => Field::advanced(Field::text('Internal name')),
            'reply_to' => Field::advanced(Field::text('Reply-to address')),
            'send_now' => Field::advanced(Field::boolean('Send now', 'Send it as soon as it is created.', false)),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $html = trim((string) ($config['html'] ?? ''));
        $text = trim((string) ($config['text'] ?? ''));

        if ($html === '' && $text === '') {
            throw new InvalidArgumentException('Give the message as HTML or plain text.');
        }

        $created = (array) $this->resend($run, $config, 'POST', '/broadcasts', [
            'audience_id' => $this->requiredString($config, 'audience_id', 'The audience'),
            'from' => $this->sender($config),
            'subject' => $this->oneLine($this->requiredString($config, 'subject', 'The subject')),
            'html' => $html === '' ? null : $html,
            'text' => $text === '' ? null : $text,
            'name' => filled($config['name'] ?? null) ? $this->oneLine($config['name']) : null,
            'reply_to' => filled($config['reply_to'] ?? null) ? $this->email($config, 'reply_to') : null,
        ]);
        $sent = false;

        if (($config['send_now'] ?? false) && isset($created['id'])) {
            $this->resend($run, $config, 'POST', '/broadcasts/'.rawurlencode((string) $created['id']).'/send', []);
            $sent = true;
        }

        return ['id' => $created['id'] ?? null, 'sent' => $sent];
    }
}
