<?php

namespace Agent1o1\Toolbox\Integrations\Jira;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Update Project', 'Changes a project\'s name, description, lead or link. Only the fields you fill in change.', ActionEffect::Write)]
class JiraUpdateProjectNode extends AbstractJiraNode
{
    protected function configFields(): array
    {
        return [
            ...$this->siteFields(),
            'project' => Field::required(Field::dynamic('Project', 'jira.projects', 'Pick a project, or give its key, e.g. APP.', 'APP')),
            'name' => Field::text('Name'),
            'description' => Field::textarea('Description'),
            'lead' => Field::dynamic('Lead', 'jira.users', 'Who leads it.', 'ada@acme.com'),
            'url' => Field::advanced(Field::text('Project link', 'A web address shown on the project.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $key = $this->projectKey($config);

        $body = array_filter([
            'name' => filled($config['name'] ?? null) ? (string) $config['name'] : null,
            'description' => filled($config['description'] ?? null) ? (string) $config['description'] : null,
            'leadAccountId' => $this->resolveUser($run, $config, $config['lead'] ?? null),
            'url' => filled($config['url'] ?? null) ? (string) $config['url'] : null,
        ], fn (mixed $value): bool => $value !== null);

        if ($body === []) {
            throw new InvalidArgumentException('Fill in at least one field to change.');
        }

        return $this->shapeProject($this->request($run, $config, 'PUT', '/project/'.rawurlencode($key), ['expand' => 'description,lead'], $body));
    }
}
