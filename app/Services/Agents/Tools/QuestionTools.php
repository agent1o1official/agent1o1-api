<?php

namespace App\Services\Agents\Tools;

use Agent1o1\Agents\UserQuestions;
use App\Ai\Tools\Workspace\AskUserTool;

/**
 * `AskUserTool`, only where someone is reading along and can answer: see
 * `ToolScope::hasPersonReadingAlong()`.
 */
class QuestionTools implements ToolGroup
{
    public function __construct(private readonly UserQuestions $questions) {}

    /**
     * @return array<int, AskUserTool>
     */
    public function tools(ToolScope $scope): array
    {
        return $scope->hasPersonReadingAlong() ? [new AskUserTool($scope->context, $this->questions)] : [];
    }
}
