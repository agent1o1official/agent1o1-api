<?php

namespace Agent1o1\Toolbox\Integrations\Postmark;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Send Email', 'Sends a transactional email, with opens and link tracking, tags and metadata.', ActionEffect::External)]
class PostmarkSendEmailNode extends AbstractPostmarkNode
{
    protected function configFields(): array
    {
        return [
            'sender_email' => Field::required(Field::text('From address', 'A confirmed sender signature or domain.', 'hello@acme.com')),
            'sender_name' => Field::advanced(Field::text('From name')),
            'to' => Field::required(Field::emails('To', 'Up to 50 addresses.')),
            'cc' => Field::advanced(Field::emails('Cc')),
            'bcc' => Field::advanced(Field::emails('Bcc')),
            'reply_to' => Field::advanced(Field::text('Reply-to address')),
            'tag' => Field::advanced(Field::text('Tag', 'One label to group this mail in the stats.')),
            'track_opens' => Field::advanced(Field::boolean('Track opens', null, false)),
            'track_links' => Field::advanced(Field::select('Track links', ['None' => 'No', 'HtmlAndText' => 'HTML and text', 'HtmlOnly' => 'HTML only', 'TextOnly' => 'Text only'], null, 'None')),
            'metadata' => Field::advanced(Field::json('Metadata (JSON)', 'Your own values, returned with events, e.g. {"order": "1001"}.')),
            'headers' => Field::advanced(Field::json('Headers (JSON)', 'Extra headers as name and value, e.g. {"X-Entity-Ref-ID": "123"}.')),
            'stream' => $this->streamField(),
            'subject' => Field::required(Field::text('Subject')),
            'html' => Field::textarea('Message (HTML)'),
            'text' => Field::textarea('Message (plain text)', 'The plain version; sent along with the HTML, or alone.'),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $to = $this->emails($config, 'to');

        if ($to === [] || count($to) > 50) {
            throw new InvalidArgumentException('Give between 1 and 50 recipients.');
        }

        $headers = [];

        foreach ((array) ($this->decoded($config['headers'] ?? null, 'The headers') ?? []) as $name => $value) {
            $headers[] = ['Name' => $this->oneLine($name), 'Value' => $this->oneLine($value)];
        }

        $cc = $this->emails($config, 'cc');
        $bcc = $this->emails($config, 'bcc');
        $replyTo = filled($config['reply_to'] ?? null) ? $this->email($config, 'reply_to') : null;
        $envelope = [
            'From' => $this->sender($config),
            'To' => implode(',', $to),
            'Cc' => $cc === [] ? null : implode(',', $cc),
            'Bcc' => $bcc === [] ? null : implode(',', $bcc),
            'ReplyTo' => $replyTo,
            'Tag' => filled($config['tag'] ?? null) ? $this->oneLine($config['tag']) : null,
            'TrackOpens' => ($config['track_opens'] ?? false) ? true : null,
            'TrackLinks' => in_array($config['track_links'] ?? 'None', ['HtmlAndText', 'HtmlOnly', 'TextOnly'], true) ? $config['track_links'] : null,
            'Metadata' => $this->decoded($config['metadata'] ?? null, 'The metadata'),
            'Headers' => $headers === [] ? null : $headers,
            'MessageStream' => $this->stream($config),
        ];

        $html = trim((string) ($config['html'] ?? ''));
        $text = trim((string) ($config['text'] ?? ''));

        if ($html === '' && $text === '') {
            throw new InvalidArgumentException('Give the message as HTML or plain text.');
        }

        $sent = (array) $this->postmark($run, $config, 'POST', '/email', [
            ...$envelope,
            'Subject' => $this->oneLine($this->requiredString($config, 'subject', 'The subject')),
            'HtmlBody' => $html === '' ? null : $html,
            'TextBody' => $text === '' ? null : $text,
        ]);

        return ['sent' => true, 'message_id' => $sent['MessageID'] ?? null, 'to' => $to, 'submitted_at' => $sent['SubmittedAt'] ?? null];
    }
}
