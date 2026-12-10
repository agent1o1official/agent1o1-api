<?php

namespace Agent1o1\Agents\Contracts;

use Agent1o1\Toolbox\Runs\Run;
use Closure;

/**
 * What agent work may spend, and charging for it. Credits and plans belong to
 * the app's billing: the agent engine asks before it starts work, charges
 * for the side work a turn does, and lets the app hold what a turn is about
 * to spend while it runs.
 */
interface AgentBilling
{
    /**
     * Throws when the workspace may not start new agent work now.
     */
    public function ensureCanStart(string $workspaceId): void;

    /**
     * Charges for embedding a knowledge document.
     *
     * @param  array{input_tokens: int, provider: string|null, model: string|null}  $usage
     */
    public function chargeForEmbeddings(string $workspaceId, string $sourceId, array $usage, string $reason): void;

    /**
     * Charges for the model call that reviewed an agent's action.
     *
     * @param  array<string, mixed>  $usage
     */
    public function chargeForActionReview(string $workspaceId, array $usage): void;

    /**
     * Charges for a node an agent ran as a tool.
     *
     * @param  array<string, mixed>|null  $usage
     */
    public function chargeForToolNode(string $workspaceId, string $nodeType, ?array $usage): void;

    /**
     * Runs the turn, holding what a turn typically spends while it runs, so
     * work started meanwhile sees the credits it is about to spend.
     *
     * @param  Closure(): void  $turn
     */
    public function whileTurnRuns(Run $run, Closure $turn): void;
}
