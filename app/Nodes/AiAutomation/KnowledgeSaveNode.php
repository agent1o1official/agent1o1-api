<?php

namespace App\Nodes\AiAutomation;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Concerns\DescribedByAttributes;
use Agent1o1\Toolbox\Nodes\Contracts\DeclaresEffect;
use Agent1o1\Toolbox\Nodes\Contracts\DeclaresOutputSchema;
use Agent1o1\Toolbox\Nodes\Contracts\HasIcon;
use Agent1o1\Toolbox\Nodes\Contracts\NodeContract;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Enums\NodeCategory;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use App\Models\Workspaces\Workspace;
use App\Services\Agents\KnowledgeBase;
use InvalidArgumentException;

/**
 * Adds text to the shared knowledge base, so a workflow can feed it: save
 * every solved ticket, every meeting summary, every published page. Saving
 * under a source that already exists replaces it instead of piling up
 * copies.
 */
#[Node('Knowledge Save', 'Adds text to your knowledge base so agents and Knowledge Search can find it. Saving the same source again replaces it.', ActionEffect::Write, category: NodeCategory::AiAutomation)]
class KnowledgeSaveNode implements DeclaresEffect, DeclaresOutputSchema, HasIcon, NodeContract
{
    use DescribedByAttributes;

    public function __construct(private readonly KnowledgeBase $knowledgeBase) {}

    public function icon(): string
    {
        return 'bookmark-add-01';
    }

    protected function configFields(): array
    {
        return [
            'text' => Field::required(Field::textarea('Text to save', 'The document, answer or notes. Use {{templates}} to take it from an earlier step.')),
            'source' => Field::required(Field::text('Name', 'What this is called, e.g. a title or ticket number. Saving the same name again replaces the earlier version.', 'Refund policy')),
            'collection' => Field::text('Collection', 'Group it with related documents.', 'workflows'),
            'replace' => Field::advanced(Field::boolean('Replace an earlier version', 'Swap the text previously saved under this name instead of adding to it.', true)),
        ];
    }

    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'source' => ['title' => 'Name', 'description' => 'The name it was saved under.'],
                'collection' => ['title' => 'Collection', 'description' => 'The collection it was saved in.'],
                'chunks' => ['title' => 'Passages', 'description' => 'How many searchable passages it was split into.'],
            ],
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $text = trim((string) ($config['text'] ?? ''));
        $source = trim((string) ($config['source'] ?? ''));

        if ($text === '' || $source === '') {
            throw new InvalidArgumentException('Both the text and its name are needed to save to the knowledge base.');
        }

        $collection = filled($config['collection'] ?? null) ? trim((string) $config['collection']) : 'workflows';

        $chunks = $this->knowledgeBase->ingest(
            Workspace::query()->findOrFail($run->workspaceId()),
            $text,
            $source,
            $collection,
            ['saved_by' => 'workflow', 'run_id' => $run->runId()],
            replaceSource: (bool) ($config['replace'] ?? true),
        );

        return ['source' => $source, 'collection' => $collection, 'chunks' => $chunks->count()];
    }
}
