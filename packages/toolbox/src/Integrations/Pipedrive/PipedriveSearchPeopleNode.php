<?php

namespace Agent1o1\Toolbox\Integrations\Pipedrive;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Search People', 'Finds persons by words in their name, email or notes.', ActionEffect::Read, type: 'pipedrive_search_persons')]
class PipedriveSearchPeopleNode extends AbstractPipedriveNode
{
    protected function configFields(): array
    {
        return [
            'term' => Field::required(Field::text('Search', 'At least 2 characters.', 'acme')),
            'exact' => Field::advanced(Field::boolean('Exact match only', null, false)),
            'limit' => Field::integer('Max results', null, 25, 1, 500),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $term = $this->requiredString($config, 'term', 'The search');

        if (mb_strlen($term) < 2 && ! ($config['exact'] ?? false)) {
            throw new InvalidArgumentException('Search for at least 2 characters.');
        }

        $found = $this->pipedrive($run, $config, 'GET', '/persons/search', ['term' => $term, 'exact_match' => (bool) ($config['exact'] ?? false), 'limit' => $this->limit($config, 25, 500)]);
        $items = array_values(array_filter(array_map(fn (mixed $row): ?array => is_array($row) && is_array($row['item'] ?? null) ? $row['item'] : null, (array) data_get($found, 'data.items', []))));

        return ['persons' => array_map($this->shapeRecord(...), $items), 'count' => count($items)];
    }
}
