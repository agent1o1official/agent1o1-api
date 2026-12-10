<?php

namespace Agent1o1\Workflows\Exceptions;

use RuntimeException;

/**
 * A draft graph save was made from a copy that is no longer current: the
 * graph was saved elsewhere (another tab, a colleague, the builder) after
 * the caller loaded it. Mapped to a 409 in `bootstrap/app.php` with the
 * current version, so the editor can reload or deliberately overwrite.
 */
class WorkflowGraphConflictException extends RuntimeException
{
    public function __construct(public readonly int $currentVersion)
    {
        parent::__construct('This workflow was changed somewhere else since you opened it. Reload to see the latest version, or keep your copy to replace it.');
    }
}
