<?php

namespace Agent1o1\Toolbox\Integrations\Hunter;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Find Company', 'Looks up a company from its domain: name, what it does, industry, size, location and social profiles.', ActionEffect::Read)]
class HunterFindCompanyNode extends AbstractHunterNode
{
    protected function configFields(): array
    {
        return [
            'domain' => Field::required(Field::text('Company domain', 'e.g. acme.com.', 'acme.com')),
        ];
    }

    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'found' => ['title' => 'Found', 'description' => 'True when Hunter knows the company.'],
                'name' => ['title' => 'Name', 'description' => 'The company’s name.'],
                'description' => ['title' => 'Description', 'description' => 'What the company does.'],
                'industry' => ['title' => 'Industry', 'description' => 'Its industry.'],
                'size' => ['title' => 'Size', 'description' => 'Its headcount range.'],
                'country' => ['title' => 'Country', 'description' => 'Where it is based.'],
                'city' => ['title' => 'City', 'description' => 'The city.'],
                'linkedin' => ['title' => 'LinkedIn', 'description' => 'Its LinkedIn page.'],
                'domain' => ['title' => 'Domain', 'description' => 'The domain looked up.'],
            ],
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $domain = $this->domain($config);
        $data = $this->data($this->hunterClient($run, $config)->get('/companies/find', ['domain' => $domain]));

        return [
            'found' => filled($data['name'] ?? null),
            'name' => $data['name'] ?? null,
            'description' => $data['description'] ?? null,
            'industry' => $data['category']['industry'] ?? $data['category']['sector'] ?? null,
            'size' => $data['metrics']['employeesRange'] ?? $data['metrics']['employees'] ?? null,
            'country' => $data['geo']['country'] ?? null,
            'city' => $data['geo']['city'] ?? null,
            'linkedin' => filled($data['linkedin']['handle'] ?? null) ? 'https://www.linkedin.com/'.ltrim((string) $data['linkedin']['handle'], '/') : null,
            'domain' => $domain,
        ];
    }
}
