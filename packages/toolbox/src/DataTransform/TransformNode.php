<?php

namespace Agent1o1\Toolbox\DataTransform;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Concerns\DescribedByAttributes;
use Agent1o1\Toolbox\Nodes\Contracts\DeclaresEffect;
use Agent1o1\Toolbox\Nodes\Contracts\HasIcon;
use Agent1o1\Toolbox\Nodes\Contracts\NodeContract;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Enums\NodeCategory;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use Illuminate\Support\Arr;

/**
 * Reshapes data: `config.mapping` is `{output_key: "dot.path.into.context"}`.
 * Paths are resolved against `$context` as-is: templating
 * (`{{ node.output }}` expressions) lands in Stage 5, see
 * docs/WORKFLOWS_AGENTS_BUILD_PLAN.md.
 */
#[Node('Transform', 'Reshapes data by mapping output keys to dot-paths into the run context.', ActionEffect::Read, category: NodeCategory::DataTransform)]
class TransformNode implements DeclaresEffect, HasIcon, NodeContract
{
    use DescribedByAttributes;

    public function icon(): string
    {
        return 'arrow-data-transfer-horizontal';
    }

    protected function configFields(): array
    {
        return [
            'mapping' => Field::required(Field::keyValue('Fields', 'Each output key is set from a path into the run, e.g. nodes.fetch.output.email or input.name.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $mapping = $config['mapping'] ?? [];

        $output = [];

        foreach ($mapping as $outputKey => $path) {
            $output[$outputKey] = Arr::get($context, $path);
        }

        return $output;
    }
}
