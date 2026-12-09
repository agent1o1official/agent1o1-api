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
use Agent1o1\Toolbox\Support\UntrustedContent;
use App\Models\Workspaces\Workspace;
use App\Services\Agents\KnowledgeBase;

/**
 * Searches the workspace knowledge base from a workflow: the same hybrid
 * (meaning plus exact words) ranking agents use, over the shared knowledge
 * only. A member's private Brain is never visible to a workflow, because a
 * run is not that member.
 */
#[Node('Knowledge Search', 'Searches your knowledge base for the passages that best answer a question, with their sources, ready to hand to an AI step.', ActionEffect::Read, category: NodeCategory::AiAutomation)]
class KnowledgeSearchNode implements DeclaresEffect, DeclaresOutputSchema, HasIcon, NodeContract
{
    use DescribedByAttributes;

    public function __construct(private readonly KnowledgeBase $knowledgeBase) {}

    public function icon(): string
    {
        return 'book-open-01';
    }

    protected function configFields(): array
    {
        return [
            'query' => Field::required(Field::textarea('What to look for', 'A question or keywords. Use {{templates}} to take it from an earlier step.')),
            'collection' => Field::text('Collection', 'Optional. Search only this collection of the knowledge base.', 'help-center'),
            'max_results' => Field::integer('Most passages', 'How many passages to return.', 5, 1, 20),
        ];
    }

    public function outputSchema(): array
    {
        return [
            'type' => 'object',
            'properties' => [
                'results' => ['title' => 'Passages', 'description' => 'The matches, best first: text, source, collection and score.'],
                'context' => ['title' => 'Context', 'description' => 'The passages as one block of text to put in an AI prompt. Marked as outside content, so the AI treats it as data.'],
                'count' => ['title' => 'Count', 'description' => 'How many passages matched.'],
                'found' => ['title' => 'Found', 'description' => 'True when at least one passage matched.'],
                'result' => ['title' => 'Branch', 'description' => 'found or none, so an edge can follow it.'],
            ],
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $query = trim((string) ($config['query'] ?? ''));

        if ($query === '') {
            throw new \InvalidArgumentException('What to look for is empty.');
        }

        $workspace = Workspace::query()->findOrFail($run->workspaceId());
        $collection = filled($config['collection'] ?? null) ? trim((string) $config['collection']) : null;
        $limit = max(1, min(20, (int) ($config['max_results'] ?? 5)));

        $results = $this->knowledgeBase->search($workspace, $query, $collection, $limit, excludeArtifactCollections: true)
            ->map(fn (array $hit): array => [
                'text' => $hit['text'],
                'source' => $hit['source'],
                'collection' => $hit['collection'],
                'url' => $hit['url'],
                'score' => round($hit['score'], 4),
            ])
            ->values()
            ->all();

        return [
            'results' => $results,
            'context' => $results === [] ? '' : UntrustedContent::wrap('knowledge_base', implode("\n\n---\n\n", array_map(
                fn (array $hit): string => ($hit['source'] !== null ? "[{$hit['source']}]\n" : '').$hit['text'],
                $results,
            ))),
            'count' => count($results),
            'found' => $results !== [],
            'result' => $results === [] ? 'none' : 'found',
        ];
    }
}
