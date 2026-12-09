<?php

namespace Agent1o1\Toolbox\Runs;

/**
 * The run a node executes in, as far as a node needs to know it. The app's
 * run model implements it, so a node never depends on how runs are stored.
 */
interface RunContext
{
    /**
     * The run's id.
     */
    public function runId(): string;

    /**
     * The workspace the run belongs to.
     */
    public function workspaceId(): string;

    /**
     * The user who started the run, or null when nobody did (a schedule or a
     * webhook, say).
     */
    public function triggeredById(): ?string;

    /**
     * How the run was started, such as `manual`, `schedule` or `webhook`.
     */
    public function triggerType(): string;
}
