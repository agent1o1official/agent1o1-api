<?php

namespace App\Services\Agents\Tools;

use App\Ai\Tools\Workspace\AskUserTool;
use App\Services\Agents\UserQuestions;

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
