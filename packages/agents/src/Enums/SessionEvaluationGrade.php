<?php

namespace Agent1o1\Agents\Enums;

/**
 * The outcome of one `AgentSessionEvaluation`, computed deterministically by
 * `Services\Agents\SessionEvaluationGrader`, never by the judge model
 * itself. `pass` needs nothing, `needs_review`
 * is worth a look, `needs_attention` pages the workspace's owners/admins.
 */
enum SessionEvaluationGrade: string
{
    case Pass = 'pass';
    case NeedsReview = 'needs_review';
    case NeedsAttention = 'needs_attention';
}
