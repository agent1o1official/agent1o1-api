<?php

namespace Agent1o1\Toolbox\Integrations\Typeform;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Create Webhook', 'Sends each new response of a form to a URL (create or update, by tag). Not needed for triggers: those are set up for you.', ActionEffect::Write)]
class TypeformCreateWebhookNode extends AbstractTypeformNode
{
    protected function configFields(): array
    {
        return [
            'form_id' => Field::required($this->formField()),
            'tag' => Field::required(Field::text('Tag', 'A name for this webhook on the form (letters, digits, - and _).', 'crm-sync')),
            'url' => Field::required(Field::text('URL', 'Where to send responses. Must be https.', 'https://example.com/hook')),
            'secret' => Field::advanced(Field::text('Secret', 'Typeform signs each request with it (Typeform-Signature).')),
            'enabled' => Field::boolean('Enabled', null, true),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $form = $this->formId($config);
        $tag = $this->requiredString($config, 'tag', 'The tag');
        $url = $this->requiredString($config, 'url', 'The URL');

        if (preg_match('/^[\w-]{1,64}$/', $tag) !== 1) {
            throw new InvalidArgumentException('A tag has letters, digits, - and _ only (up to 64).');
        }

        if (! str_starts_with($url, 'https://')) {
            throw new InvalidArgumentException('Typeform only sends to https:// URLs.');
        }

        $hook = (array) $this->typeform($run, $config, 'PUT', "/forms/{$form}/webhooks/".rawurlencode($tag), array_filter([
            'url' => $url,
            'enabled' => filter_var($config['enabled'] ?? true, FILTER_VALIDATE_BOOLEAN),
            'secret' => filled($config['secret'] ?? null) ? (string) $config['secret'] : null,
            'verify_ssl' => true,
            'event_types' => ['form_response' => true],
        ], fn (mixed $value): bool => $value !== null));

        return ['tag' => $hook['tag'] ?? $tag, 'url' => $hook['url'] ?? $url, 'enabled' => $hook['enabled'] ?? null, 'form_id' => $form];
    }
}
