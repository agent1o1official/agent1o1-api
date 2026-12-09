<?php

namespace Agent1o1\Toolbox\Integrations\DropboxSign;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Send Template for Signature', 'Sends one of your Dropbox Sign templates, with its signature fields already placed, to the people filling each role.', ActionEffect::External)]
class DropboxSignSendFromTemplateNode extends AbstractDropboxSignNode
{
    protected function configFields(): array
    {
        return [
            'template_id' => Field::required(Field::text('Template ID', 'From List Templates, or Dropbox Sign > Templates.', 'c26b8a16784a872da37ea946b9ddec7c1e11dff6')),
            'signers' => Field::required(Field::json('Who signs', 'One entry per role in the template: [{"role": "Client", "name": "Ada Lovelace", "email": "ada@example.com"}]. The role must match the template’s role name.', 'array')),
            'subject' => Field::text('Email subject', 'Leave empty to use the template’s.'),
            'message' => Field::textarea('Email message', 'Leave empty to use the template’s.'),
            'custom_fields' => Field::keyValue('Fill in fields', 'Optional. Values for the template’s merge fields: the field name on the left, what to put in it on the right.'),
            ...$this->testModeField(),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $templateId = trim((string) ($config['template_id'] ?? ''));

        if (preg_match('/^[0-9a-f]{20,64}$/i', $templateId) !== 1) {
            throw new InvalidArgumentException('That is not a template ID. Use the ID from List Templates.');
        }

        $signers = $this->signers($config, needRole: true);
        $custom = is_array($config['custom_fields'] ?? null) ? $config['custom_fields'] : [];

        $body = $this->dropboxSignClient($run, $config)->post('/signature_request/send_with_template', array_filter([
            'template_ids' => [$templateId],
            'signers' => array_map(fn (array $signer): array => ['role' => $signer['role'], 'name' => $signer['name'], 'email_address' => $signer['email_address']], $signers),
            'subject' => filled($config['subject'] ?? null) ? mb_substr(trim((string) $config['subject']), 0, 255) : null,
            'message' => filled($config['message'] ?? null) ? mb_substr(trim((string) $config['message']), 0, 5000) : null,
            'custom_fields' => $custom === [] ? null : array_map(fn (mixed $name, mixed $value): array => ['name' => (string) $name, 'value' => (string) $value], array_keys($custom), array_values($custom)),
            'test_mode' => (bool) ($config['test_mode'] ?? false) ? 1 : 0,
        ], fn (mixed $value): bool => $value !== null));

        return [...$this->shapeRequest((array) ($body['signature_request'] ?? [])), 'sent_to' => array_column($signers, 'email_address')];
    }

    public function outputSchema(): array
    {
        return (new DropboxSignSendRequestNode)->outputSchema();
    }
}
