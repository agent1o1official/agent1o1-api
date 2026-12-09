<?php

namespace Agent1o1\Toolbox\Integrations\Linear;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Update Project Update', 'Edits the text or health of a project status update.', ActionEffect::Write)]
class LinearUpdateStatusUpdateNode extends AbstractLinearNode
{
    protected function configFields(): array
    {
        return [
            'update_id' => Field::required(Field::text('Update id', 'The "id" of an update from List Project Updates or Create Project Update.')),
            'body' => Field::textarea('Update', 'The new text. Markdown is supported.'),
            'health' => Field::select('Health', ['onTrack' => 'On track', 'atRisk' => 'At risk', 'offTrack' => 'Off track']),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $input = array_filter([
            'body' => filled($config['body'] ?? null) ? (string) $config['body'] : null,
            'health' => filled($config['health'] ?? null) ? (string) $config['health'] : null,
        ], fn (mixed $value): bool => $value !== null);

        if ($input === []) {
            throw new InvalidArgumentException('Fill in at least one field to change.');
        }

        $data = $this->graphql($run, $config, 'mutation($id: String!, $input: ProjectUpdateUpdateInput!) { projectUpdateUpdate(id: $id, input: $input) { success projectUpdate { '.self::STATUS_UPDATE_FIELDS.' } } }', ['id' => $this->requiredString($config, 'update_id', 'The update id'), 'input' => $input]);
        $this->assertSucceeded($data, 'projectUpdateUpdate', 'update the project update');

        return $this->shapeStatusUpdate((array) data_get($data, 'projectUpdateUpdate.projectUpdate'));
    }
}
