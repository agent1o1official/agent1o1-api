<?php

namespace Agent1o1\Toolbox\Integrations\Typeform;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Create Form', 'Creates a form from a title and a list of questions in Typeform\'s own JSON (type, title, properties).', ActionEffect::Write)]
class TypeformCreateFormNode extends AbstractTypeformNode
{
    protected function configFields(): array
    {
        return [
            'title' => Field::required(Field::text('Title', null, 'Customer survey')),
            'fields' => Field::json('Questions', 'A list such as [{"type": "short_text", "title": "Your name?"}, {"type": "email", "title": "Your email?"}].', 'array'),
            'workspace_id' => Field::dynamic('Workspace', 'typeform.workspaces', 'Create it in this workspace. Leave empty for the default one.', 'My workspace'),
            'hidden' => Field::advanced(Field::list('Hidden fields', 'Names of values to pass in the link, e.g. utm_source.', 'utm_source')),
            'settings' => Field::advanced(Field::json('Settings (JSON)', 'Typeform settings, e.g. {"language": "en", "is_public": true}.')),
            'definition' => Field::advanced(Field::json('Full definition (JSON)', 'Anything else the Create Form API takes (welcome_screens, thankyou_screens, logic, theme). Merged with the settings above.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $title = $this->requiredString($config, 'title', 'The title');
        $fields = array_values((array) ($this->decoded($config['fields'] ?? null, 'The questions') ?? []));

        foreach ($fields as $field) {
            if (! is_array($field) || ! filled($field['type'] ?? null) || ! filled($field['title'] ?? null)) {
                throw new InvalidArgumentException('Every question needs a type and a title.');
            }
        }

        $hidden = array_values(array_filter(array_map('trim', is_array($config['hidden'] ?? null) ? $config['hidden'] : explode(',', (string) ($config['hidden'] ?? '')))));
        $body = [
            ...(array) ($this->decoded($config['definition'] ?? null, 'The full definition') ?? []),
            'title' => $title,
            'fields' => $fields === [] ? null : $fields,
            'hidden' => $hidden === [] ? null : $hidden,
            'settings' => $this->decoded($config['settings'] ?? null, 'The settings'),
            'workspace' => filled($config['workspace_id'] ?? null) ? ['href' => $this->workspaceHref($run, $config, (string) $config['workspace_id'])] : null,
        ];

        return $this->shapeForm((array) $this->typeform($run, $config, 'POST', '/forms', array_filter($body, fn (mixed $value): bool => $value !== null)));
    }

    /**
     * Typeform names a workspace by its link, not its id.
     *
     * @param  array<string, mixed>  $config
     */
    private function workspaceHref(RunContext $run, array $config, string $id): string
    {
        return $this->host($run, $config).'/workspaces/'.rawurlencode($id);
    }
}
